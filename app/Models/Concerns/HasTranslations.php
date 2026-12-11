<?php

namespace App\Models\Concerns;

/**
 * Shows text columns in the visitor's language.
 *
 * The original value stays in its own column (English). Other languages live in the
 * "translations" JSON column: {"ar": {"title": "...", "description": "..."}}.
 * Reading a column listed in $translatable returns the version for the current
 * locale when one exists, otherwise the original.
 *
 * @property array<string, array<string, mixed>>|null $translations
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
    }

    /**
     * @return list<string>
     */
    public function translatableAttributes(): array
    {
        return property_exists($this, 'translatable') ? $this->translatable : [];
    }

    public function getAttribute($key): mixed
    {
        if (is_string($key) && in_array($key, $this->translatableAttributes(), true)) {
            $translated = $this->translation($key);

            if ($translated !== null && $translated !== '') {
                return $translated;
            }
        }

        return parent::getAttribute($key);
    }

    /**
     * Editing while the site is in another language updates that language's text, when it has one.
     */
    public function setAttribute($key, $value): mixed
    {
        $locale = app()->getLocale();

        if ($this->exists && is_string($key) && in_array($key, $this->translatableAttributes(), true)
            && $locale !== $this->baseLocale() && $this->translation($key, $locale) !== null) {
            return $this->setTranslation($locale, $key, $value);
        }

        return parent::setAttribute($key, $value);
    }

    /**
     * The text of a column in one language, or null when it has no translation.
     */
    public function translation(string $key, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();

        if ($locale === $this->baseLocale()) {
            return null;
        }

        $translations = parent::getAttribute('translations');

        return is_array($translations) ? ($translations[$locale][$key] ?? null) : null;
    }

    /**
     * The value stored in the column itself, whatever the current language.
     */
    public function original(string $key): mixed
    {
        return parent::getAttribute($key);
    }

    public function setTranslation(string $locale, string $key, mixed $value): static
    {
        $translations = parent::getAttribute('translations') ?? [];
        $translations[$locale][$key] = $value;
        parent::setAttribute('translations', $translations);

        return $this;
    }

    /**
     * Removes one language's text for a column, so the original shows again.
     */
    public function forgetTranslation(string $locale, string $key): static
    {
        $translations = parent::getAttribute('translations') ?? [];
        unset($translations[$locale][$key]);

        if (($translations[$locale] ?? null) === []) {
            unset($translations[$locale]);
        }

        parent::setAttribute('translations', $translations === [] ? null : $translations);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function setTranslations(string $locale, array $values): static
    {
        foreach ($values as $key => $value) {
            if ($value !== null && $value !== '') {
                $this->setTranslation($locale, $key, $value);
            }
        }

        return $this;
    }

    private function baseLocale(): string
    {
        return 'en';
    }
}
