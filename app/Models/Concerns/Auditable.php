<?php

namespace App\Models\Concerns;

use App\Support\Audit;
use Illuminate\Support\Str;

/**
 * Records creates, updates and deletes of a model in the audit trail.
 *
 * Optional on the model:
 *   protected string $auditArea = 'payment';        // groups the log (see AuditLog::AREAS)
 *   protected array $auditIgnore = ['balance_cents']; // fields that change too often to be worth logging
 *   protected array $auditOnly = ['status'];         // log updates only when one of these changed
 *   public function auditLabel(): string             // how the record is named in the log
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            Audit::record($model->auditAction('created'), 'Added '.$model->auditName(), $model);
        });

        static::updated(function ($model) {
            $changes = $model->auditChanges();
            if ($changes === []) {
                return;
            }

            $fields = collect(array_keys($changes))->map(fn ($f) => str_replace(['_cents', '_'], ['', ' '], $f))->implode(', ');
            Audit::record($model->auditAction('updated'), 'Changed '.$model->auditName().': '.$fields, $model, $changes);
        });

        static::deleted(function ($model) {
            Audit::record($model->auditAction('deleted'), 'Removed '.$model->auditName(), $model);
        });
    }

    public function auditLabel(): string
    {
        foreach (['code', 'name', 'reference', 'title', 'label'] as $field) {
            if (filled($this->getAttribute($field))) {
                return (string) $this->getAttribute($field);
            }
        }

        return '#'.$this->getKey();
    }

    protected function auditName(): string
    {
        return Str::lower(Str::headline(class_basename($this))).' '.$this->auditLabel();
    }

    protected function auditAction(string $event): string
    {
        return ($this->auditArea ?? Str::snake(class_basename($this))).'.'.Str::snake(class_basename($this)).'_'.$event;
    }

    /** @return array<string, array{0: mixed, 1: mixed}> */
    protected function auditChanges(): array
    {
        $ignore = array_merge(['updated_at', 'created_at'], $this->auditIgnore ?? []);
        $only = $this->auditOnly ?? null;
        $changed = array_diff_key($this->getChanges(), array_flip($ignore));

        if ($only !== null && array_intersect(array_keys($changed), $only) === []) {
            return [];
        }

        $out = [];
        foreach ($changed as $field => $new) {
            $old = $this->getRawOriginal($field);
            $out[$field] = [static::auditValue($old), static::auditValue($this->getAttributes()[$field] ?? $new)];
        }

        return $out;
    }

    private static function auditValue(mixed $v): mixed
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d H:i');
        }
        if ($v instanceof \BackedEnum) {
            return $v->value;
        }
        if (is_array($v) || is_object($v)) {
            return json_encode($v);
        }

        return is_string($v) ? mb_strimwidth($v, 0, 120, '…') : $v;
    }
}
