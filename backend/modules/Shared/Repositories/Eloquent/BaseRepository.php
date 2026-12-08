<?php

namespace Modules\Shared\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * Único sítio onde se escrevem consultas à base de dados. Os repositórios de cada módulo estendem
 * esta classe e implementam a sua interface (Repositories/Contracts), que é o que os Services recebem.
 *
 * @template TModel of Model
 *
 * @implements RepositoryInterface<TModel>
 */
abstract class BaseRepository implements RepositoryInterface
{
    /** @return class-string<TModel> */
    abstract protected function model(): string;

    /** @return Builder<TModel> */
    protected function query(): Builder
    {
        return $this->model()::query();
    }

    public function find(string $id): ?Model
    {
        return $this->query()->find($id);
    }

    public function findOrFail(string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    public function create(array $attributes): Model
    {
        return $this->query()->create($attributes);
    }

    public function update(Model $model, array $attributes): Model
    {
        $model->fill($attributes)->save();

        return $model->refresh();
    }

    public function delete(Model $model): void
    {
        $model->delete();
    }

    /** Número de linhas por página pedido pelo cliente, limitado para proteger a API. */
    protected function perPage(?int $perPage, int $default = 15): int
    {
        return max(1, min($perPage ?? $default, 100));
    }
}
