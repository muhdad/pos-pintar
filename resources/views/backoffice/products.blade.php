<x-app-layout>
    @section('page_title', 'Manajemen Menu Kasir')

    @if (session('status'))
        <div class="mb-4 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">✓</span>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold p-1">✕</button>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center text-xs font-bold">✕</span>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 font-bold p-1">✕</button>
        </div>
    @endif

    <div x-data="{
        categoryModalOpen: false,
        editCategoryModalOpen: false,
        editingCategory: { id: '', name: '' },

        productModalOpen: false,
        isEditingProduct: false,
        productModalTitle: 'Tambah Menu Kasir',
        productFormAction: '{{ route('backoffice.products.store') }}',
        productName: '',
        categoryId: '{{ $categories->first()->id ?? '' }}',
        sellingPrice: '',
        isActive: true,
        filterCategory: '',
        searchMenu: '',

        openCreateProductModal() {
            this.isEditingProduct = false;
            this.productModalTitle = 'Tambah Menu Kasir';
            this.productFormAction = '{{ route('backoffice.products.store') }}';
            this.productName = '';
            this.categoryId = '{{ $categories->first()->id ?? '' }}';
            this.sellingPrice = '';
            this.isActive = true;
            this.productModalOpen = true;
        },

        openEditProductModal(product) {
            this.isEditingProduct = true;
            this.productModalTitle = 'Edit Menu: ' + product.name;
            this.productFormAction = '/backoffice/products/' + product.id;
            this.productName = product.name;
            this.categoryId = product.category_id;
            this.sellingPrice = Number(product.selling_price);
            this.isActive = Boolean(product.is_active);
            this.productModalOpen = true;
        },

        openEditCategoryModal(cat) {
            this.editingCategory = { id: cat.id, name: cat.name };
            this.editCategoryModalOpen = true;
        },

        formatRupiah(val) {
            if (val === null || val === undefined || val === '') return '';
            const num = String(val).replace(/\D/g, '');
            return num ? Number(num).toLocaleString('id-ID') : '';
        },
        parseRupiah(val) {
            const clean = String(val).replace(/\D/g, '');
            return clean ? parseInt(clean, 10) : '';
        },

        matchesFilter(name, categoryId) {
            const catOk = !this.filterCategory || String(categoryId) === String(this.filterCategory);
            const searchOk = !this.searchMenu || name.toLowerCase().includes(this.searchMenu.toLowerCase());
            return catOk && searchOk;
        }
    }" class="space-y-5 max-w-7xl mx-auto">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-lg shadow-xs">
                    🍲
                </span>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-800 tracking-tight">Manajemen Menu Kasir</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola daftar menu, kategori, harga jual, dan status tampil di layar kasir POS.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="categoryModalOpen = true"
                        class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold text-xs transition shadow-xs">
                    + Kategori
                </button>

                <button type="button"
                        @click="openCreateProductModal()"
                        class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs tracking-wide transition shadow-xs flex items-center gap-1.5 active:translate-y-px">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Menu</span>
                </button>
            </div>
        </div>

        <!-- Category Bar -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-2.5">
            <div class="flex items-center justify-between text-xs">
                <span class="font-bold uppercase tracking-wider text-slate-400 text-[10px]">Kategori Menu Kasir</span>
                <span class="text-slate-500 text-[11px] font-mono">{{ $categories->count() }} Kategori</span>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button"
                        @click="filterCategory = ''"
                        class="px-3 py-1 rounded-xl text-xs font-semibold border transition"
                        :class="filterCategory === '' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                    Semua ({{ $products->count() }})
                </button>
                @foreach ($categories as $cat)
                    <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl border text-xs transition"
                         :class="String(filterCategory) === '{{ $cat->id }}' ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-700'">
                        <button type="button" @click="filterCategory = '{{ $cat->id }}'" class="font-semibold">
                            {{ $cat->name }} ({{ $products->where('category_id', $cat->id)->count() }})
                        </button>
                        <button type="button"
                                @click="openEditCategoryModal({{ Js::from($cat) }})"
                                title="Edit Kategori"
                                class="text-slate-400 hover:text-slate-800 p-0.5 ml-0.5">
                            ✎
                        </button>
                        <form method="POST"
                              action="{{ route('backoffice.categories.destroy', $cat->id) }}"
                              onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Hapus Kategori" class="text-slate-400 hover:text-rose-600 p-0.5">✕</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Search & Menu List -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/60">
                <span class="text-xs font-bold text-slate-700">Daftar Menu Tampil di Kasir POS</span>
                <input type="text"
                       x-model="searchMenu"
                       placeholder="Cari nama menu..."
                       class="w-full sm:w-64 text-xs rounded-xl border-slate-200 bg-white py-1.5 px-3 focus:ring-emerald-400 focus:border-emerald-400">
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead>
                        <tr class="text-slate-500 font-bold border-b border-slate-200/80 bg-slate-50/70 uppercase text-[10px] tracking-wider">
                            <th class="py-3 px-4">Nama Menu</th>
                            <th class="py-3 px-3">Kategori</th>
                            <th class="py-3 px-3 text-right">Harga Jual</th>
                            <th class="py-3 px-3 text-center">Tampil di Kasir</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($products as $product)
                            <tr class="hover:bg-slate-50/70 transition"
                                x-show="matchesFilter('{{ addslashes($product->name) }}', '{{ $product->category_id }}')">
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-800 block">{{ $product->name }}</span>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $product->category->name ?? 'Reguler' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-mono tabular-nums font-bold text-emerald-700 text-sm">
                                    Rp{{ number_format($product->selling_price, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <form method="POST" action="{{ route('backoffice.products.toggle', $product->id) }}">
                                        @csrf
                                        <button type="submit"
                                                title="Klik untuk aktif/nonaktifkan di layar kasir"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition {{ $product->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}">
                                            {{ $product->is_active ? '✓ Aktif di Kasir' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                @click="openEditProductModal({{ Js::from($product) }})"
                                                class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold transition">
                                            Edit
                                        </button>

                                        <form method="POST"
                                              action="{{ route('backoffice.products.destroy', $product->id) }}"
                                              onsubmit="return confirm('Hapus menu {{ $product->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition"
                                                    title="Hapus Menu">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-xs text-slate-400">
                                    Belum ada menu kasir terdaftar. Klik "+ Tambah Menu" untuk menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Category Modal -->
        <div x-show="categoryModalOpen" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-xs" x-cloak>
            <div class="bg-white rounded-2xl max-w-sm w-full p-5 border border-slate-200 shadow-xl" @click.outside="categoryModalOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-800">Tambah Kategori Menu</h3>
                    <button type="button" @click="categoryModalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
                </div>
                <form method="POST" action="{{ route('backoffice.categories.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="Contoh: Soto, Minuman, Tambahan"
                               class="w-full rounded-xl border-slate-200 px-3 py-2 text-xs">
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="categoryModalOpen = false" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Category Modal -->
        <div x-show="editCategoryModalOpen" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-xs" x-cloak>
            <div class="bg-white rounded-2xl max-w-sm w-full p-5 border border-slate-200 shadow-xl" @click.outside="editCategoryModalOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-800">Edit Kategori</h3>
                    <button type="button" @click="editCategoryModalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
                </div>
                <form :action="'/backoffice/categories/' + editingCategory.id" method="POST" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kategori</label>
                        <input type="text" name="name" x-model="editingCategory.name" required class="w-full rounded-xl border-slate-200 px-3 py-2 text-xs">
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="editCategoryModalOpen = false" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Create / Edit Simple Menu Modal -->
        <div x-show="productModalOpen" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-xs" x-cloak>
            <div class="bg-white rounded-2xl max-w-md w-full p-5 border border-slate-200 shadow-xl" @click.outside="productModalOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800" x-text="productModalTitle"></h3>
                        <p class="text-[11px] text-slate-500">Atur nama menu, kategori, & harga jual di layar kasir.</p>
                    </div>
                    <button type="button" @click="productModalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
                </div>

                @if($categories->isEmpty())
                    <div class="mt-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                        Tambahkan minimal satu kategori terlebih dahulu lewat tombol "+ Kategori".
                    </div>
                @else
                    <form :action="productFormAction" method="POST" class="mt-4 space-y-3.5 text-xs">
                        @csrf
                        <input type="hidden" name="_method" :value="isEditingProduct ? 'PUT' : 'POST'">

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Menu <span class="text-rose-500">*</span></label>
                            <input type="text"
                                   name="name"
                                   x-model="productName"
                                   required
                                   placeholder="Contoh: Soto Ayam Campur Nasi"
                                   class="w-full rounded-xl border-slate-200 px-3 py-2 text-xs">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                            <select name="category_id" x-model="categoryId" required class="w-full rounded-xl border-slate-200 px-3 py-2 text-xs bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Harga Jual di Kasir (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-slate-400 font-mono text-xs font-bold">Rp</span>
                                <input type="text"
                                       inputmode="numeric"
                                       :value="formatRupiah(sellingPrice)"
                                       @input="sellingPrice = parseRupiah($event.target.value)"
                                       required
                                       placeholder="15.000"
                                       class="w-full rounded-xl border-slate-200 pl-9 pr-3 py-2 text-sm font-mono font-bold text-slate-900">
                            </div>
                            <input type="hidden" name="selling_price" :value="sellingPrice">
                        </div>

                        <label class="flex items-center gap-2 pt-1 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="isActive" class="rounded text-emerald-600">
                            <span class="font-semibold text-slate-700">Tampilkan Menu di Layar Kasir POS</span>
                        </label>

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="productModalOpen = false" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                                <span x-text="isEditingProduct ? 'Simpan Perubahan' : 'Simpan Menu'"></span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
