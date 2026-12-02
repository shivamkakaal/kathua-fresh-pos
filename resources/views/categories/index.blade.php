@extends('layouts.app', ['header' => 'Product Categories'])

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4" x-data="{ editMode: false, editId: null, editName: '', editDesc: '' }">
    <!-- Left: Add/Edit Category Form -->
    <div class="bg-white p-4 rounded border border-slate-200 shadow-sm space-y-3 h-fit">
        <h4 class="font-bold text-slate-900 uppercase text-xs border-b border-slate-100 pb-2" x-text="editMode ? 'Edit Category' : 'Create New Category'"></h4>

        <form :action="editMode ? '{{ url('categories') }}/' + editId : '{{ route('categories.store') }}'" method="POST" class="space-y-3 text-xs">
            @csrf
            <template x-if="editMode">
                <input type="hidden" name="_method" value="PUT">
            </template>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Category Name *</label>
                <input type="text" name="name" x-model="editName" required placeholder="e.g. Rice and Grains"
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded focus:ring-1 focus:ring-emerald-500">
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Description</label>
                <textarea name="description" x-model="editDesc" rows="3" placeholder="Brief description..."
                          class="w-full px-2.5 py-1.5 border border-slate-300 rounded"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" x-show="editMode" @click="editMode = false; editName = ''; editDesc = '';"
                        class="px-3 py-1.5 border border-slate-200 text-slate-600 rounded">Cancel</button>
                <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold shadow-sm"
                        x-text="editMode ? 'Update Category' : 'Save Category'"></button>
            </div>
        </form>
    </div>

    <!-- Right: Categories List Table -->
    <div class="lg:col-span-2 min-w-0 bg-white rounded border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between">
            <h4 class="font-bold text-slate-900 uppercase text-xs">Category Directory ({{ count($categories) }})</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 font-semibold">Name</th>
                        <th class="px-3 py-2.5 font-semibold">Slug</th>
                        <th class="px-3 py-2.5 font-semibold text-center">Products</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $cat)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 font-medium text-slate-900">
                                {{ $cat->name }}
                                @if($cat->description)
                                    <span class="block text-[10px] text-slate-400">{{ $cat->description }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 font-mono text-slate-500 text-[11px]">{{ $cat->slug }}</td>
                            <td class="px-3 py-2 text-center font-mono font-bold text-slate-700">{{ $cat->products_count }}</td>
                            <td class="px-3 py-2 text-right space-x-2">
                                <button type="button" @click="editMode = true; editId = {{ $cat->id }}; editName = '{{ addslashes($cat->name) }}'; editDesc = '{{ addslashes($cat->description) }}';"
                                        class="text-blue-700 hover:underline font-medium">Edit</button>
                                <form action="{{ route('categories.destroy', $cat->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline font-medium">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-400">No categories found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
