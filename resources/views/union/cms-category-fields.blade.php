@includeIsolated('union.cms-field', [
    'prefix' => $formId.'-', 'name' => 'name', 'label' => 'Category name', 'limit' => 80, 'required' => true,
    'value' => $showCategoryErrors ? old('name', $category?->name) : $category?->name, 'showErrors' => $showCategoryErrors,
])
@includeIsolated('union.cms-field', [
    'prefix' => $formId.'-', 'name' => 'description', 'label' => 'Short description', 'limit' => 200,
    'value' => $showCategoryErrors ? old('description', $category?->description) : $category?->description, 'showErrors' => $showCategoryErrors,
])
<div class="flex flex-wrap items-center gap-x-5 gap-y-1 sm:col-span-2">
    <input type="hidden" name="default_sensitive" value="0">
    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium">
        <input type="checkbox" name="default_sensitive" value="1" @checked($showCategoryErrors ? (bool) old('default_sensitive') : $category?->default_sensitive)>
        Sensitive by default
    </label>
    @if($category)
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium">
            <input type="checkbox" name="is_active" value="1" @checked($showCategoryErrors ? (bool) old('is_active') : $category->is_active)>
            Accepting reports
        </label>
    @endif
</div>
