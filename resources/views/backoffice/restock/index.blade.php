<x-app-layout>
    @section('page_title', 'Restock & Bukti Pengeluaran')

    <div class="space-y-6 max-w-7xl mx-auto" x-data="{
        itemName: '',
        amount: '',
        supplierName: '',
        sourceAccount: 'CASH_DRAWER',
        transactionDate: '{{ date('Y-m-d') }}',
        notes: '',
        previewUrl: null,
        modalProofOpen: false,
        modalProofUrl: '',
        modalProofTitle: '',
        quickItems: ['Belanja Ayam & Daging', 'Sayuran & Bumbu Soto', 'Beras & Bahan Pokok', 'Gas LPG & Minyak Goreng', 'Teh, Gula & Es Batu', 'Kemasan, Cup & Plastik'],

        onFileChange(event) {
            const file = event.target.files[0];
            if (file) {
                this.previewUrl = URL.createObjectURL(file);
            } else {
                this.previewUrl = null;
            }
        },

        openProofModal(url, title) {
            this.modalProofUrl = url;
            this.modalProofTitle = title || 'Bukti Restock';
            this.modalProofOpen = true;
        },

        formatRupiah(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        }
    }">

        <!-- Flash Status Notification -->
        @if (session('status'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">✓</span>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold p-1">✕</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs font-medium space-y-1 shadow-xs">
                <div class="flex items-center gap-2 font-bold">
                    <span class="w-5 h-5 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center text-xs">✕</span>
                    <span>Periksa kesalahan input berikut:</span>
                </div>
                <ul class="list-disc list-inside pl-7 text-[11px] text-rose-700">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-lg shadow-xs">
                    🧾
                </span>
                <div>
                    <h1 class="text-xl font-bold text-slate-800 tracking-tight">Restock & Bukti Pengeluaran</h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Catat belanja restock harian beserta foto bukti nota/struk untuk memotong omset & menghitung laba bersih pemilik.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('backoffice.restock.export-excel', request()->query()) }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 hover:bg-emerald-100 text-xs font-semibold shadow-xs transition flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Export Excel Restock</span>
                </a>
            </div>
        </div>

        <!-- KPI Ringkas Pengeluaran Restock -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pengeluaran Restock Hari Ini</span>
                <div class="text-xl font-bold text-rose-600 font-mono tabular-nums mt-1">
                    Rp {{ number_format($totalTodayRestock ?? 0, 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 mt-1 block">{{ \Carbon\Carbon::today()->translatedFormat('d F Y') }}</span>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Restock Bulan Ini</span>
                <div class="text-xl font-bold text-slate-800 font-mono tabular-nums mt-1">
                    Rp {{ number_format($totalMonthRestock ?? 0, 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 mt-1 block">Otomatis memotong pendapatan bulan {{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</span>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kelengkapan Bukti Nota (Bulan Ini)</span>
                <div class="text-xl font-bold text-emerald-700 font-mono tabular-nums mt-1">
                    {{ $proofCount ?? 0 }} / {{ $monthRestockCount ?? 0 }} Nota
                </div>
                <span class="text-[11px] text-slate-500 mt-1 block">Transaksi restock dilengkapi foto bukti</span>
            </div>
        </div>

        <!-- Main Grid: Form Catat Restock (5 cols) + Riwayat & Bukti Restock (7 cols) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Left: Form Input Restock & Upload Bukti -->
            <div class="lg:col-span-5">
                <form method="POST"
                      action="{{ route('backoffice.restock.store') }}"
                      enctype="multipart/form-data"
                      class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                    @csrf

                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            <h2 class="text-sm font-bold text-slate-800">Catat Pengeluaran Restock</h2>
                        </div>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Simpel & Ada Bukti
                        </span>
                    </div>

                    <!-- Quick Tag Suggestions -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1.5">Pilih Cepat Item Restock (Opsional):</label>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="tag in quickItems" :key="tag">
                                <button type="button"
                                        @click="itemName = tag"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition"
                                        :class="itemName === tag ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                                    <span x-text="tag"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- 1. Nama Item / Keterangan Restock -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Item / Kebutuhan Restock <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="item_name"
                               x-model="itemName"
                               required
                               placeholder="Contoh: Belanja Ayam 10kg, Sayur, & Bumbu Pasar"
                               class="w-full text-xs rounded-xl border-slate-200 py-2.5 px-3 font-medium text-slate-800 focus:ring-emerald-400 focus:border-emerald-400 shadow-xs">
                    </div>

                    <!-- 2. Nominal Pengeluaran -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Total Pengeluaran Restock (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400 font-mono">Rp</span>
                            <input type="number"
                                   name="amount"
                                   x-model="amount"
                                   min="1"
                                   step="any"
                                   required
                                   placeholder="Contoh: 350000"
                                   class="w-full text-sm rounded-xl border-slate-200 pl-9 py-2.5 pr-3 font-mono font-bold text-slate-900 focus:ring-emerald-400 focus:border-emerald-400 shadow-xs">
                        </div>
                        <span x-show="Number(amount) > 0" x-cloak class="text-[11px] font-semibold text-rose-600 font-mono mt-1 block">
                            Pengeluaran: <span x-text="formatRupiah(amount)"></span>
                        </span>
                    </div>

                    <!-- 3. Tanggal & Sumber Dana -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tanggal Belanja <span class="text-rose-500">*</span></label>
                            <input type="date"
                                   name="transaction_date"
                                   x-model="transactionDate"
                                   required
                                   class="w-full text-xs rounded-xl border-slate-200 py-2 px-3 focus:ring-emerald-400 focus:border-emerald-400">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Sumber Dana Kas <span class="text-rose-500">*</span></label>
                            <select name="source_account"
                                    x-model="sourceAccount"
                                    required
                                    class="w-full text-xs rounded-xl border-slate-200 py-2 px-3 bg-white focus:ring-emerald-400 focus:border-emerald-400">
                                <option value="CASH_DRAWER">Laci Kasir (Cash Drawer)</option>
                                <option value="BANK_ACCOUNT">Transfer Bank / QRIS</option>
                                <option value="PETTY_CASH">Kas Kecil (Petty Cash)</option>
                            </select>
                        </div>
                    </div>

                    <!-- 4. Toko / Supplier & Catatan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Toko / Pasar / Supplier</label>
                            <input type="text"
                                   name="supplier_name"
                                   x-model="supplierName"
                                   placeholder="Contoh: Pasar Induk / Pak Budi"
                                   class="w-full text-xs rounded-xl border-slate-200 py-2 px-3 focus:ring-emerald-400 focus:border-emerald-400">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
                            <input type="text"
                                   name="notes"
                                   x-model="notes"
                                   placeholder="Keterangan tambahan..."
                                   class="w-full text-xs rounded-xl border-slate-200 py-2 px-3 focus:ring-emerald-400 focus:border-emerald-400">
                        </div>
                    </div>

                    <!-- 5. Upload Foto Bukti Restock / Nota -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Foto Bukti Restock / Struk Belanja
                            <span class="text-[10px] font-normal text-slate-400">(Maks. 5MB — Kamera / Galeri)</span>
                        </label>
                        <label class="flex flex-col items-center justify-center w-full p-4 border-2 border-dashed border-slate-300 hover:border-emerald-400 rounded-2xl bg-slate-50/70 hover:bg-emerald-50/30 cursor-pointer transition text-center">
                            <template x-if="!previewUrl">
                                <div class="space-y-1">
                                    <span class="text-2xl block">📸</span>
                                    <span class="text-xs font-semibold text-slate-700 block">Klik untuk Foto Nota atau Pilih Gambar</span>
                                    <span class="text-[10px] text-slate-400 block">JPG, PNG, WEBP — langsung dari tablet/HP</span>
                                </div>
                            </template>
                            <template x-if="previewUrl">
                                <div class="space-y-2 w-full">
                                    <img :src="previewUrl" alt="Preview Bukti Restock" class="max-h-40 mx-auto rounded-xl border border-slate-200 shadow-xs object-contain">
                                    <span class="text-[11px] font-semibold text-emerald-700 block">✓ Foto siap diunggah (klik untuk ganti)</span>
                                </div>
                            </template>
                            <input type="file"
                                   name="receipt_image"
                                   accept="image/*"
                                   capture="environment"
                                   @change="onFileChange($event)"
                                   class="hidden">
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Pengeluaran & Bukti Restock</span>
                    </button>
                </form>
            </div>

            <!-- Right: Riwayat Pengeluaran Restock & Bukti Nota -->
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Daftar Pengeluaran Restock & Bukti</h3>
                            <span class="text-[11px] text-slate-500">Seluruh catatan belanja bahan & nota restock</span>
                        </div>

                        <form method="GET" action="{{ route('backoffice.restock') }}" class="flex flex-wrap items-center gap-1.5">
                            <input type="month"
                                   name="month"
                                   value="{{ ($selectedMonth ?? date('Y-m')) === 'all' ? '' : ($selectedMonth ?? date('Y-m')) }}"
                                   onchange="this.form.submit()"
                                   class="text-xs rounded-xl border-slate-200 bg-white py-1.5 px-2.5 font-mono text-slate-700">
                            <input type="text"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari item/toko..."
                                   class="text-xs rounded-xl border-slate-200 bg-white py-1.5 px-2.5 w-36 text-slate-700">
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700 transition">
                                Cari
                            </button>
                        </form>
                    </div>

                    @if ($restocks->isNotEmpty())
                        <div class="divide-y divide-slate-100">
                            @foreach ($restocks as $item)
                                <div class="p-4 hover:bg-slate-50/70 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-3 min-w-0">
                                        @if ($item->receipt_image_path)
                                            <button type="button"
                                                    @click="openProofModal('{{ asset($item->receipt_image_path) }}', '{{ addslashes($item->description) }}')"
                                                    class="w-14 h-14 rounded-xl border border-slate-200 overflow-hidden shrink-0 bg-slate-100 hover:ring-2 hover:ring-emerald-400 transition group relative"
                                                    title="Klik untuk memperbesar foto bukti">
                                                <img src="{{ asset($item->receipt_image_path) }}" alt="Bukti" class="w-full h-full object-cover">
                                                <span class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 text-white text-[9px] font-bold flex items-center justify-center transition">Lihat</span>
                                            </button>
                                        @else
                                            <div class="w-14 h-14 rounded-xl border border-dashed border-slate-200 shrink-0 bg-slate-50 flex flex-col items-center justify-center text-slate-400">
                                                <span class="text-base">🧾</span>
                                                <span class="text-[8px] font-medium">No Foto</span>
                                            </div>
                                        @endif

                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-bold text-xs text-slate-800">{{ $item->description }}</span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                                <span class="font-mono">{{ $item->transaction_date ? $item->transaction_date->format('d/m/Y') : '-' }}</span>
                                                <span>•</span>
                                                <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 font-medium text-[10px]">
                                                    {{ $item->source_account === 'CASH_DRAWER' ? 'Laci Kasir' : ($item->source_account === 'BANK_ACCOUNT' ? 'Transfer Bank' : 'Kas Kecil') }}
                                                </span>
                                                @if ($item->reference_id)
                                                    <span>• Toko: <strong class="text-slate-700">{{ $item->reference_id }}</strong></span>
                                                @endif
                                                <span>• Oleh: {{ $item->user?->name ?? 'Admin' }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                        <div class="text-left sm:text-right">
                                            <span class="text-sm font-bold text-rose-600 font-mono tabular-nums block">
                                                -Rp {{ number_format($item->amount, 0, ',', '.') }}
                                            </span>
                                            @if ($item->receipt_image_path)
                                                <button type="button"
                                                        @click="openProofModal('{{ asset($item->receipt_image_path) }}', '{{ addslashes($item->description) }}')"
                                                        class="text-[10px] font-semibold text-emerald-700 hover:underline">
                                                    📎 Lihat Bukti Foto
                                                </button>
                                            @else
                                                <span class="text-[10px] text-slate-400">Belum ada foto bukti</span>
                                            @endif
                                        </div>

                                        <form method="POST"
                                              action="{{ route('backoffice.restock.destroy', $item->id) }}"
                                              onsubmit="return confirm('Hapus catatan restock ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition"
                                                    title="Hapus Restock">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($restocks->hasPages())
                            <div class="p-4 border-t border-slate-100">
                                {{ $restocks->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-14 text-slate-400 text-xs">
                            <span class="text-3xl block mb-2">🧾</span>
                            Belum ada catatan pengeluaran restock pada periode ini.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Modal Zoom Preview Bukti Restock -->
        <div x-show="modalProofOpen"
             x-cloak
             class="fixed inset-0 bg-slate-900/75 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-4 shadow-2xl border border-slate-200 space-y-3"
                 @click.outside="modalProofOpen = false">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-bold text-slate-800 truncate pr-4" x-text="modalProofTitle"></h3>
                    <button type="button" @click="modalProofOpen = false" class="text-slate-400 hover:text-slate-800 font-bold p-1">✕</button>
                </div>
                <div class="bg-slate-50 rounded-xl p-2 flex items-center justify-center max-h-[70vh] overflow-auto">
                    <img :src="modalProofUrl" alt="Bukti Restock" class="max-h-[65vh] w-auto rounded-lg object-contain">
                </div>
                <div class="flex justify-end gap-2">
                    <a :href="modalProofUrl" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                        Buka Ukuran Penuh
                    </a>
                    <button type="button" @click="modalProofOpen = false" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
