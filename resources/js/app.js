// Helper Alpine untuk UI Folder Dokumen BAGASTA.
// Didaftarkan lewat alpine:init agar selalu tersedia setelah Livewire memuat Alpine,
// termasuk saat baris dokumen/komponen baru disisipkan tanpa reload halaman.
document.addEventListener('alpine:init', () => {
    if (!window.Alpine) {
        return;
    }

    // Pohon folder sidebar: state buka/tutup disimpan per modul di localStorage.
    window.Alpine.data('bagastaFolderTree', (moduleKey, initialIds) => ({
        expanded: [],
        storageKey: 'bagasta:folder-tree:' + moduleKey + ':expanded',

        init() {
            this.expanded = this.sanitize(initialIds);
            const stored = this.readStored();
            const merged = this.sanitize([...this.expanded, ...stored]);
            if (merged.join(',') !== this.expanded.join(',')) {
                this.expanded = merged;
                this.$wire.call('syncExpandedFolders', this.expanded);
            }
            // Simpan hasil merge (termasuk ancestor folder aktif) agar reload berikutnya konsisten.
            this.persist();
        },

        sanitize(values) {
            return [...new Set((Array.isArray(values) ? values : [])
                .map(Number)
                .filter((value) => Number.isInteger(value) && value > 0))];
        },

        readStored() {
            try {
                return this.sanitize(JSON.parse(localStorage.getItem(this.storageKey) || '[]'));
            } catch (error) {
                return [];
            }
        },

        persist() {
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.expanded));
            } catch (error) {
                // localStorage dapat diblokir browser; state server tetap berfungsi.
            }
        },

        isOpen(id) {
            return this.expanded.includes(Number(id));
        },

        toggle(id) {
            const folderId = Number(id);
            this.expanded = this.expanded.includes(folderId)
                ? this.expanded.filter((value) => value !== folderId)
                : [...this.expanded, folderId];
            this.persist();
            this.$wire.call('toggleFolder', folderId);
        },
    }));

    // Menu aksi dokumen: posisi fixed agar tidak terpotong overflow tabel,
    // lengkap dengan navigasi keyboard dan penutupan saat klik luar.
    window.Alpine.data('documentActions', () => ({
        open: false,
        focusIndex: 0,
        copied: false,
        menuStyle: '',

        toggle() {
            this.open ? this.close() : this.openMenu();
        },

        openMenu() {
            this.open = true;
            this.focusIndex = 0;
            this.$nextTick(() => {
                this.positionMenu();
                this.items()[0]?.focus();
            });
        },

        // Menu memakai position fixed agar tidak terpotong scroll container tabel.
        positionMenu() {
            const trigger = this.$refs.trigger;
            const menu = this.$refs.menu;
            if (!trigger || !menu) {
                return;
            }
            const rect = trigger.getBoundingClientRect();
            const width = menu.offsetWidth || 192;
            const height = menu.offsetHeight || 0;
            const margin = 8;
            const left = Math.max(margin, Math.min(rect.right - width, window.innerWidth - width - margin));
            let top = rect.bottom + 4;
            if (top + height > window.innerHeight - margin) {
                top = Math.max(margin, rect.top - height - 4);
            }
            this.menuStyle = `top:${Math.round(top)}px;left:${Math.round(left)}px;`;
        },

        close() {
            this.open = false;
        },

        closeAndRestore() {
            if (!this.open) {
                return;
            }
            this.open = false;
            this.$refs.trigger?.focus();
        },

        items() {
            if (!this.$refs.menu) {
                return [];
            }
            return Array.from(this.$refs.menu.querySelectorAll('[role="menuitem"]'));
        },

        focusItem(index) {
            const items = this.items();
            if (!items.length) {
                return;
            }
            this.focusIndex = ((index % items.length) + items.length) % items.length;
            items[this.focusIndex].focus();
        },

        move(delta) {
            this.focusItem(this.focusIndex + delta);
        },

        openAt(index) {
            this.open = true;
            this.$nextTick(() => {
                this.positionMenu();
                const items = this.items();
                if (!items.length) {
                    return;
                }
                this.focusIndex = index < 0 ? items.length - 1 : Math.min(index, items.length - 1);
                items[this.focusIndex].focus();
            });
        },

        copyLink(event) {
            const value = event.currentTarget.dataset.copy || '';
            const clipboard = navigator.clipboard;
            if (!clipboard || typeof clipboard.writeText !== 'function') {
                return;
            }
            clipboard.writeText(value).then(() => {
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 1500);
            }).catch(() => {
                // Clipboard dapat diblokir browser; pengguna tetap bisa memakai menu Unduh/Buka Tautan.
            });
        },
    }));
});
