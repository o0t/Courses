<?php

if (! function_exists('toast')) {
    /**
     * Shows a short message on the next page the visitor sees.
     *
     * @param  'success'|'error'|'warning'|'info'|null  $type
     */
    function toast(string $message, ?string $type = 'success'): void
    {
        session()->flash('toast', ['message' => $message, 'type' => $type ?? 'success']);
    }
}
