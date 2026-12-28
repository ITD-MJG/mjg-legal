<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ModelPermissions
{
    private const ACTIONS = ['view-any', 'view', 'create', 'edit', 'delete'];

    /**
     * Standard policy permissions for every model in app/Models, e.g. "view-any-agreements".
     *
     * @return array<int, string>
     */
    public static function names(): array
    {
        $names = [];
        foreach (File::files(app_path('Models')) as $file) {
            $model = $file->getFilenameWithoutExtension();
            if (! is_subclass_of("App\\Models\\{$model}", Model::class)) {
                continue;
            }

            $subject = Str::plural(Str::kebab($model));
            foreach (self::ACTIONS as $action) {
                $names[] = "{$action}-{$subject}";
            }
        }

        return $names;
    }
}
