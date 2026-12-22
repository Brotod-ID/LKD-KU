<footer class="app-footer">
  <div class="footer-main">
    <div class="footer-brand">
      <img src="public/images/IMG_7084.PNG" alt="Logo LKD Kabupaten Kuningan" />
      <div>
        <strong>LKD-KU</strong>
        <span>Lembaga Kemasyarakatan Desa Kabupaten Kuningan</span>
      </div>
    </div>

    <div class="footer-info">
      <div class="footer-section">
        <h2>Navigasi</h2>
        <a href="dashboard.php?menu=beranda">Beranda</a>
        <a href="dashboard.php?menu=profil">Profil LKD</a>
        <?php if (!$isGuest): ?>
          <a href="dashboard.php?menu=pengaduan">Pengaduan &amp; Aspirasi</a>
        <?php endif; ?>
      </div>

      <div class="footer-section">
        <h2>Bantuan</h2>
        <?php if (!$isGuest): ?>
          <a href="dashboard.php?menu=dokumen">Dokumen &amp; Regulasi</a>
        <?php endif; ?>
        <a href="dashboard.php?menu=pemetaan">Peta Kecamatan</a>
        <a href="dashboard.php?menu=profil">Tentang LKD-KU</a>
      </div>
    </div>

    <div class="footer-social">
      <h2>Ikuti Kami</h2>
      <div class="footer-social-links" aria-label="Media sosial Kabupaten Kuningan">
        <a href="https://www.facebook.com/PemdaKabupatenKuningan" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
          <i class="bi bi-facebook"></i>
        </a>
        <a href="https://www.instagram.com/dpmdkuningan/" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
          <i class="bi bi-instagram"></i>
        </a>
        <a href="https://www.youtube.com/@PemkabKuningan" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
          <i class="bi bi-youtube"></i>
        </a>
        <a href="https://kuningankab.go.id/" target="_blank" rel="noopener noreferrer" aria-label="Website Kabupaten Kuningan">
          <i class="bi bi-globe2"></i>
        </a>
      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <span>&copy; <?= date('Y') ?> LKD-KU Kabupaten Kuningan</span>
    <span>Didukung oleh layanan informasi DPMD Kabupaten Kuningan</span>
  </div>
</footer>
