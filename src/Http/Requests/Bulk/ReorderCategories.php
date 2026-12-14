<?php

namespace TeamTeaTime\Forum\Http\Requests\Bulk;

use Illuminate\Foundation\Http\FormRequest;
use TeamTeaTime\Forum\{
    Actions\Bulk\UpdateCategoryTree as Action,
    Events\UserBulkReorderedCategories,
    Http\Requests\FulfillableRequestInterface,
    Http\Requests\Traits\AuthorizesAfterValidation,
    Support\Authorization\CategoryAuthorization,
    Support\Validation\CategoryRules,
};

class ReorderCategories extends FormRequest implements FulfillableRequestInterface
{
    use AuthorizesAfterValidation;

    public function rules(): array
    {
        return CategoryRules::bulk();
    }

    public function authorizeValidated(): bool
    {
        return CategoryAuthorization::move($this->user());
    }

    private function sanitize(array $tree): array
    {
        return array_values(array_map(function (array $node): array {
            $clean = ['id' => (int) $node['id']];

            if (isset($node['children']) && is_array($node['children'])) {
                $clean['children'] = $this->sanitize($node['children']);
            }

            return $clean;
        }, $tree));
    }

    public function fulfill()
    {
        $categoryData = $this->sanitize($this->validated()['categories']);
        $action = new Action($categoryData);
        $categoriesAffected = $action->execute();

        UserBulkReorderedCategories::dispatch($this->user(), $categoriesAffected, $categoryData);

        return $categoriesAffected;
    }
}
