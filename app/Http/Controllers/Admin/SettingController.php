<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Platform settings the admin changes without a deploy: the site-wide notice, the home page FAQ and demo mode.
 */
class SettingController extends Controller
{
    /** @var list<string> */
    public const LOCALES = ['en', 'ar'];

    public function edit(Request $request): View
    {
        $faq = collect(self::LOCALES)->mapWithKeys(fn (string $locale) => [
            $locale => collect(Setting::get('faq', [])[$locale] ?? [])->map(fn (array $item) => $item['question'].' :: '.$item['answer'])->implode("\n"),
        ]);

        return view('admin.settings', [
            'announcement' => Setting::get('announcement', []),
            'faq' => $faq,
            'demoAccounts' => (bool) config('app.demo_accounts'),
            'demoLocked' => DemoLoginController::isDemoAccount($request->user()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announcement' => ['array'],
            'announcement.*' => ['nullable', 'string', 'max:300'],
            'faq' => ['array'],
            'faq.*' => ['nullable', 'string', 'max:10000'],
            'demo_accounts' => ['boolean'],
        ]);

        Setting::put('announcement', collect(self::LOCALES)->mapWithKeys(fn (string $locale) => [$locale => trim($validated['announcement'][$locale] ?? '')])->all());
        Setting::put('faq', collect(self::LOCALES)->mapWithKeys(fn (string $locale) => [$locale => $this->parseFaq($validated['faq'][$locale] ?? '')])->all());
        if (! DemoLoginController::isDemoAccount($request->user())) {
            Setting::put('demo_accounts', $request->boolean('demo_accounts'));
        }

        toast(__('Settings saved'), 'success');

        return redirect()->route('admin.settings.edit');
    }

    /**
     * One question per line, written as "Question :: Answer".
     *
     * @return list<array{question: string, answer: string}>
     */
    private function parseFaq(string $text): array
    {
        return collect(preg_split('/\R/', $text))
            ->map(fn (string $line) => array_map('trim', explode('::', $line, 2)))
            ->filter(fn (array $parts) => count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '')
            ->map(fn (array $parts) => ['question' => $parts[0], 'answer' => $parts[1]])
            ->values()
            ->all();
    }
}
