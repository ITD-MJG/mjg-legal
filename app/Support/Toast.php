<?php

namespace App\Support;

class Toast
{
    public const SESSION_KEY = 'toasts';

    private static ?array $pendingToasts = null;

    private const DEFAULT_TITLES = [
        'success' => 'Berhasil',
        'error' => 'Gagal',
        'warning' => 'Peringatan',
        'info' => 'Informasi',
    ];

    public static function success(string $description, ?string $title = null): void
    {
        self::flash('success', $description, $title);
    }

    public static function error(string $description, ?string $title = null): void
    {
        self::flash('error', $description, $title);
    }

    public static function warning(string $description, ?string $title = null): void
    {
        self::flash('warning', $description, $title);
    }

    public static function info(string $description, ?string $title = null): void
    {
        self::flash('info', $description, $title);
    }

    public static function flash(string $category, string $description, ?string $title = null): void
    {
        if (! array_key_exists($category, self::DEFAULT_TITLES)) {
            $category = 'info';
        }

        $newFlashes = session()->get('_flash.new', []);
        $isCurrentRequest = is_array($newFlashes) && in_array(self::SESSION_KEY, $newFlashes, true);

        $toasts = $isCurrentRequest ? session()->get(self::SESSION_KEY, []) : [];
        if (! is_array($toasts)) {
            $toasts = [];
        }

        $toasts[] = [
            'category' => $category,
            'title' => $title ?? self::DEFAULT_TITLES[$category],
            'description' => $description,
        ];

        self::$pendingToasts = $toasts;

        session()->flash(self::SESSION_KEY, $toasts);
    }

    public static function pendingToasts(): ?array
    {
        return self::$pendingToasts;
    }

    public static function clearPendingToasts(): void
    {
        self::$pendingToasts = null;
    }
}
