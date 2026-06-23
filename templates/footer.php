</main>
</div> </div> <div id="modalSearchPalette" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-start justify-center pt-[10vh] px-4">
    <div class="w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200/80 overflow-hidden flex flex-col">
        <div class="flex items-center gap-3 px-4 py-3.5 border-b border-slate-100">
            <i data-lucide="search" class="w-5 h-5 text-slate-400"></i>
            <input id="inputQuerySearch" type="text" oninput="prosesFilterPencarianProsedural()" placeholder="Cari transaksi, laporan, kategori, atau pengguna..." 
                class="w-full text-xs text-slate-800 focus:outline-none placeholder-slate-400">
            <button onclick="tutupModalPencarianProsedural()" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-colors">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div id="wadahHasilSearch" class="p-2 max-h-80 overflow-y-auto text-xs text-slate-600">
            <div id="defaultSearchState">
                </div>
        </div>

        <div class="bg-slate-50 border-t border-slate-100 px-4 py-2 flex items-center gap-4 text-[10px] text-slate-400">
            <span class="flex items-center gap-1"><i data-lucide="arrow-up-down" class="w-3 h-3"></i> navigasi</span>
            <span class="flex items-center gap-1"><i data-lucide="corner-down-left" class="w-3 h-3"></i> pilih</span>
        </div>
    </div>
</div>


<div id="modalSessionTimeoutWarning" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl border border-slate-100 p-6 text-center space-y-5 relative">
        <button onclick="tutupModalSesiProsedural()" class="absolute right-4 top-4 text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-1.5 rounded-full transition-all">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
        
        <div class="w-12 h-12 rounded-full bg-amber-50 border border-amber-100 text-amber-500 flex items-center justify-center mx-auto">
            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
        </div>
        
        <div class="space-y-1">
            <h3 class="text-base font-bold text-slate-900 tracking-tight">Peringatan: Sesi Akan Berakhir</h3>
            <p class="text-xs text-slate-400 font-medium">Sesi Anda akan berakhir dalam</p>
        </div>
        
        <div class="text-5xl font-extrabold text-amber-500 tracking-tight font-mono py-1" id="modalTimerDisplay">15:00</div>
        
        <p class="text-xs text-slate-400 font-medium leading-relaxed px-2">
            Anda tidak aktif selama <span id="textDinamisMenitTidakAktif" class="font-bold text-slate-700">0 menit</span>. Perpanjang sesi atau Anda akan keluar otomatis.
        </p>
        
        <div class="flex gap-3 pt-1">
            <a href="../auth/logout.php" class="flex-1 py-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center justify-center">Keluar Sekarang</a>
            <button onclick="perpanjangSesiProsedural()" class="flex-1 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition-all shadow-sm">Perpanjang Sesi</button>
        </div>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    /* global lucide */
    let totalWaktuDetik = 15 * 60; 
    let modalMuncul = false;

    // Riwayat pencarian dinamis berbasis localStorage agar tersimpan meskipun halaman di-refresh
    let riwayatPencarianTerbaru = JSON.parse(localStorage.getItem('riwayat_pencarian')) || [
        'Laporan Bulanan Juni',
        'Transaksi Kolekte Minggu'
    ];

    function renderRiwayatTerbaru() {
        const wadahDefault = document.getElementById("defaultSearchState");
        if (!wadahDefault) return;

        let htmlRiwayat = `
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-3 py-1.5">Pencarian Terbaru</p>
            <div class="space-y-0.5 mt-1">
        `;

        riwayatPencarianTerbaru.forEach(item => {
            htmlRiwayat += `
                <div onclick="pilihRiwayatKeInput('${item}')" class="flex items-center gap-3 px-3 py-2 hover:bg-slate-50 rounded-xl cursor-pointer">
                    <i data-lucide="history" class="w-4 h-4 text-slate-400"></i> 
                    <span>${item}</span>
                </div>
            `;
        });

        htmlRiwayat += `
            </div>
            <div class="flex flex-wrap gap-1.5 px-3 pt-4 pb-2 border-t border-slate-50 mt-3">
                <span class="px-2.5 py-1 rounded-full text-[11px] bg-emerald-50 text-emerald-600 font-medium flex items-center gap-1"><span class="w-1 h-1 bg-emerald-500 rounded-full"></span> Transaksi</span>
                <span class="px-2.5 py-1 rounded-full text-[11px] bg-purple-50 text-purple-600 font-medium flex items-center gap-1"><span class="w-1 h-1 bg-purple-500 rounded-full"></span> Laporan</span>
                <span class="px-2.5 py-1 rounded-full text-[11px] bg-amber-50 text-amber-600 font-medium flex items-center gap-1"><span class="w-1 h-1 bg-amber-500 rounded-full"></span> Kategori</span>
            </div>
        `;
        wadahDefault.innerHTML = htmlRiwayat;
        lucide.createIcons();
    }

    function pilihRiwayatKeInput(teks) {
        document.getElementById("inputQuerySearch").value = teks;
        prosesFilterPencarianProsedural();
    }

    // FUNGSI PENCARIAN UTAMA MENGGUNAKAN AJAX (DATABASE ASLI)
    function prosesFilterPencarianProsedural() {
        const query = document.getElementById("inputQuerySearch").value.trim();
        const wadah = document.getElementById("wadahHasilSearch");

        if (query === "") {
            wadah.innerHTML = `<div id="defaultSearchState"></div>`;
            renderRiwayatTerbaru();
            return;
        }

        // Melakukan request ke backend PHP untuk mengambil data riil database
        fetch(`proses_pencarian.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    let htmlHasil = `
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-3 py-1.5">
                            Hasil Pencarian <span class="px-1.5 py-0.2 bg-blue-50 text-blue-600 rounded-full font-mono font-bold">${data.length}</span>
                        </p>
                        <div class="space-y-0.5 mt-1 px-1">
                    `;

                    data.forEach(item => {
                        htmlHasil += `
                            <a href="${item.url}" onclick="simpanKeRiwayatTerbaru('${item.judul}')" class="p-2.5 hover:bg-slate-50 flex items-center justify-between rounded-xl cursor-pointer transition-all block text-slate-700 decoration-none">
                                <div class="flex items-center gap-3">
                                    <div class="w-7 h-7 rounded-lg ${item.kelasTipe} flex items-center justify-center">
                                        <i data-lucide="${item.ikon}" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800">${item.judul}</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">${item.info}</p>
                                    </div>
                                </div>
                            </a>
                        `;
                    });

                    htmlHasil += `</div>`;
                    wadah.innerHTML = htmlHasil;
                } else {
                    wadah.innerHTML = `
                        <div class="py-12 flex flex-col items-center justify-center text-center space-y-3">
                            <div class="w-10 h-10 bg-slate-50 text-slate-400 flex items-center justify-center rounded-xl border"><i data-lucide="search-code" class="w-5 h-5"></i></div>
                            <p class="font-bold text-slate-800">Tidak ada hasil ditemukan.</p>
                            <p class="text-[11px] text-slate-400">Kata kunci "${query}" tidak cocok dengan data di database.</p>
                        </div>`;
                }
                lucide.createIcons();
            })
            .catch(error => {
                console.error("Gagal memuat data pencarian:", error);
            });
    }

    function simpanKeRiwayatTerbaru(judulData) {
        riwayatPencarianTerbaru = riwayatPencarianTerbaru.filter(item => item !== judulData);
        riwayatPencarianTerbaru.unshift(judulData);
        
        if (riwayatPencarianTerbaru.length > 4) {
            riwayatPencarianTerbaru.pop();
        }
        
        localStorage.setItem('riwayat_pencarian', JSON.stringify(riwayatPencarianTerbaru));
        tutupModalPencarianProsedural();
    }

    // ====================================================================
    // GLOBAL UI INTERACTION CONTROL (PROSEDURAL MURNI)
    // ====================================================================
    // FIX MENU HP: Fungsi membuka-tutup sidebar seluler agar tombol hamburger merespons lancar
    function toggleMobileMenuProsedural() {
        const sidebarMobile = document.getElementById("mobileSidebarOverlay");
        if (sidebarMobile) {
            sidebarMobile.classList.toggle("hidden");
        }
    }

    // LOGIKA DROPDOWN NAVBAR
    function toggleDropdownProfil() {
        document.getElementById("dropProfil").classList.toggle("hidden");
        document.getElementById("dropNotifikasi").classList.add("hidden");
    }

    function toggleDropdownNotifikasi() {
        document.getElementById("dropNotifikasi").classList.toggle("hidden");
        document.getElementById("dropProfil").classList.add("hidden");
    }

    function bukaModalPencarianProsedural() {
        document.getElementById("modalSearchPalette").classList.remove("hidden");
        document.getElementById("inputQuerySearch").focus();
    }

    function tutupModalPencarianProsedural() {
        document.getElementById("modalSearchPalette").classList.add("hidden");
        document.getElementById("inputQuerySearch").value = "";
        prosesFilterPencarianProsedural();
    }

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            bukaModalPencarianProsedural();
        }
        if (e.key === 'Escape') {
            tutupModalPencarianProsedural();
            tutupModalSesiProsedural();
        }
    });

    // MESIN TIMER UTAMA
    function jalankanTimerMundurSesiProsedural() {
        if (totalWaktuDetik <= 0) {
            window.location.href = "../auth/logout.php";
            return;
        }
        
        totalWaktuDetik--;
        
        let menit = Math.floor(totalWaktuDetik / 60);
        let detik = totalWaktuDetik % 60;
        
        let formatWaktuString = String(menit).padStart(2, '0') + ":" + String(detik).padStart(2, '0');
        
        document.getElementById("navTimerDisplay").innerText = formatWaktuString;

        if (totalWaktuDetik <= 60) {
            modalMuncul = true;
            document.getElementById("modalSessionTimeoutWarning").classList.remove("hidden");
        }

        if (document.getElementById("modalSessionTimeoutWarning").classList.contains("hidden") === false) {
            document.getElementById("modalTimerDisplay").innerText = formatWaktuString;
            let totalDetikBerjalan = (15 * 60) - totalWaktuDetik;
            let menitTidakAktif    = Math.floor(totalDetikBerjalan / 60);
            document.getElementById("textDinamisMenitTidakAktif").innerText = menitTidakAktif + " menit";
        }
    }

    setInterval(jalankanTimerMundurSesiProsedural, 1000);

    function perpanjangSesiProsedural() {
        totalWaktuDetik = 15 * 60;
        tutupModalSesiProsedural();
    }

    function tutupModalSesiProsedural() {
        modalMuncul = false;
        document.getElementById("modalSessionTimeoutWarning").classList.add("hidden");
    }

    document.addEventListener("DOMContentLoaded", function() { 
        lucide.createIcons(); 
        renderRiwayatTerbaru();
    });
</script>
</body>
</html>