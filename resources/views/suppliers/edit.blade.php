<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('suppliers.show', $supplier) }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅព័ត៌មានលម្អិត') }}</a>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="pencil" class="w-6 h-6 text-amber-500 shrink-0" /> <span>{{ __('កែប្រែអ្នកផ្គត់ផ្គង់') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">{{ $supplier->name }}</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('កែប្រែព័ត៌មានក្រុមហ៊ុន និងអាសយដ្ឋានទំនាក់ទំនង') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <form action="{{ route('suppliers.update', $supplier) }}" method="POST" enctype="multipart/form-data" class="space-y-6"
                  x-data="{ logoPreview: @json($supplier->logo_url), removed: false, onLogoChange(e) { const f = e.target.files[0]; if (f) { this.logoPreview = URL.createObjectURL(f); this.removed = false; } } }">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Company Logo (Optional) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('Logo ក្រុមហ៊ុន (Company Logo - មិនដាក់ក៏បាន)') }}
                        </label>
                        <div class="flex flex-wrap items-center gap-4 p-3 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50">
                            <div class="w-14 h-14 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden shrink-0">
                                <template x-if="logoPreview && !removed">
                                    <img :src="logoPreview" alt="Logo Preview" class="w-full h-full object-contain p-1">
                                </template>
                                <template x-if="!logoPreview || removed">
                                    <span class="text-sm font-black text-blue-600 dark:text-blue-400">{{ $supplier->initials }}</span>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <input type="file" name="logo" accept="image/jpeg,image/png,image/jpg,image/webp"
                                       @change="onLogoChange($event)"
                                       class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 dark:file:bg-slate-800 dark:file:text-blue-400 hover:file:bg-blue-100 cursor-pointer">
                                @if($supplier->logo)
                                <label class="inline-flex items-center gap-1.5 mt-2 text-xs text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">
                                    <input type="checkbox" name="remove_logo" value="1" x-model="removed" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                    <span>លុប Logo បច្ចុប្បន្នចេញ</span>
                                </label>
                                @endif
                            </div>
                        </div>
                        @error('logo')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Supplier Name -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ឈ្មោះអ្នកផ្គត់ផ្គង់ / ក្រុមហ៊ុន') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', $supplier->name) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none @error('name') border-rose-500 @enderror">
                        @error('name')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Supplier Code -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កូដអ្នកផ្គត់ផ្គង់ (Supplier Code)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="code" value="{{ old('code', $supplier->code) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none @error('code') border-rose-500 @enderror">
                        @error('code')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ស្ថានភាព (Status)') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="status" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="active" {{ old('status', $supplier->status) == 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                            <option value="inactive" {{ old('status', $supplier->status) == 'inactive' ? 'selected' : '' }}>អសកម្ម (Inactive)</option>
                        </select>
                    </div>

                    <!-- Contact Person -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('បុគ្គលទំនាក់ទំនង (Contact Person)') }}
                        </label>
                        <input type="text" name="contact_person" value="{{ old('contact_person', $supplier->contact_person) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Phone Number -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('លេខទូរស័ព្ទ (Phone Number)') }}
                        </label>
                        <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Email -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អ៊ីមែលផ្លូវការ (Email)') }}
                        </label>
                        <input type="email" name="email" value="{{ old('email', $supplier->email) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Address -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អាសយដ្ឋាន (Office Address)') }}
                        </label>
                        <textarea name="address" rows="2"
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('address', $supplier->address) }}</textarea>
                    </div>

                    <!-- Description / Notes -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កំណត់សម្គាល់បន្ថែម (Description / Notes)') }}
                        </label>
                        <textarea name="description" rows="3"
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('description', $supplier->description) }}</textarea>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-slate-200 dark:border-slate-700">
                    <button type="button" onclick="document.getElementById('delete-supplier-form').requestSubmit();"
                            class="px-4 py-2.5 rounded-xl bg-rose-500/10 text-rose-600 hover:bg-rose-500/20 text-xs sm:text-sm font-bold transition-all inline-flex items-center gap-1.5">
                        <x-icon name="trash" class="w-4 h-4" /> <span>{{ __('លុបអ្នកផ្គត់ផ្គង់') }}</span>
                    </button>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('suppliers.show', $supplier) }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-200 transition-all">
                            {{ __('បោះបង់') }}
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-electric hover:bg-blue-600 text-white text-sm font-bold shadow-md shadow-blue-600/20 active:scale-95 transition-all">
                            {{ __('រក្សាទុកការកែប្រែ') }}
                        </button>
                    </div>
                </div>
            </form>

            <form id="delete-supplier-form" action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</x-app-layout>
