<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ModelPermissions
{
    private const ACTIONS = ['view-any', 'view', 'create', 'edit', 'delete'];

    /** Record types with their own permissions but no model (drafting reviews are Agreement rows). */
    private const EXTRA_SUBJECTS = ['drafting-reviews'];

    /**
     * Standard policy permissions for every model in app/Models (and extra subjects), e.g. "view-any-agreements".
     *
     * @return array<int, string>
     */
    public static function names(): array
    {
        $subjects = self::EXTRA_SUBJECTS;
        foreach (File::files(app_path('Models')) as $file) {
            $model = $file->getFilenameWithoutExtension();
            if (! is_subclass_of("App\\Models\\{$model}", Model::class)) {
                continue;
            }

            $subjects[] = Str::plural(Str::kebab($model));
        }

        $names = [];
        foreach ($subjects as $subject) {
            foreach (self::ACTIONS as $action) {
                $names[] = "{$action}-{$subject}";
            }
        }

        return $names;
    }
}
