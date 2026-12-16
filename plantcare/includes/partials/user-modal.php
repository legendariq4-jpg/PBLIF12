<dialog class="modal" id="user-modal" aria-labelledby="user-modal-title">
    <form method="post" action="<?= e(url('api/admin/users.php')) ?>" data-ajax="reload" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <div class="modal__head">
            <div>
                <h2 class="modal__title" id="user-modal-title"><span data-mode="create">Tambah pengguna</span><span data-mode="edit" hidden>Ubah pengguna</span></h2>
                <p class="modal__sub">Atur identitas, peran, dan status akses akun.</p>
            </div>
            <button type="button" class="icon-btn icon-btn--sm" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
        </div>
        <div class="modal__body">
            <div class="form">
                <div class="form-alert" data-form-alert hidden><?= icon('circle-alert') ?><span data-form-alert-text></span></div>
                <div class="form-grid">
                    <div class="field">
                        <label class="field__label" for="u-name">Nama lengkap</label>
                        <input class="input" id="u-name" name="name" maxlength="100" required>
                        <?= field_error('name') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="u-city">Kota <small>opsional</small></label>
                        <input class="input" id="u-city" name="city" maxlength="100">
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="u-email">Email</label>
                        <input class="input" id="u-email" name="email" type="email" required>
                        <?= field_error('email') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="u-role">Peran</label>
                        <select class="select" id="u-role" name="role"><option value="user">Pengguna</option><option value="admin">Administrator</option></select>
                        <?= field_error('role') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="u-status">Status</label>
                        <select class="select" id="u-status" name="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select>
                        <?= field_error('status') ?>
                    </div>
                    <div class="field span-2">
                        <label class="field__label" for="u-pass">Kata sandi <small data-mode="create">min. 8 karakter</small><small data-mode="edit" hidden>kosongkan bila tidak diubah</small></label>
                        <input class="input" id="u-pass" name="password" type="password" autocomplete="new-password">
                        <?= field_error('password') ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal__foot">
            <button type="button" class="btn btn--danger-ghost" data-mode="edit" hidden data-hide-if-self
                data-confirm="Akun beserta seluruh tanaman, jadwal, dan catatannya akan dihapus permanen. Pertimbangkan menonaktifkan saja."
                data-confirm-title="Hapus pengguna ini?" data-confirm-ok="Hapus akun" data-action-url="api/admin/users.php" data-payload-id='{"action":"delete"}'><?= icon('trash-2') ?>Hapus</button>
            <span class="spacer"></span>
            <button type="button" class="btn btn--ghost" data-modal-close>Batal</button>
            <button type="submit" class="btn btn--primary"><?= icon('check') ?>Simpan</button>
        </div>
    </form>
</dialog>
