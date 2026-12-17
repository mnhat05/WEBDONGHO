</main>
<footer class="footer">
    <div class="footer-top">
        <div class="wrap footer-grid">
            <!-- Brand col -->
            <div class="footer-brand-col">
                <a class="brand" href="<?= e(url('index.php')) ?>">
                    <span class="brand-mark">T</span> THỜI GIAN<span class="brand-dot">.</span>
                </a>
                <p class="footer-tagline">Chúng tôi tin rằng mỗi chiếc đồng hồ kể một câu chuyện riêng. Hãy để Thời Gian giúp bạn tìm ra câu chuyện của mình.</p>
                <div style="display:flex;gap:12px;margin-top:16px">
                    <a href="#" style="color:rgba(255,255,255,.5);font-size:18px;transition:.2s" aria-label="Facebook">ⓕ</a>
                    <a href="#" style="color:rgba(255,255,255,.5);font-size:18px;transition:.2s" aria-label="Instagram">◎</a>
                    <a href="#" style="color:rgba(255,255,255,.5);font-size:18px;transition:.2s" aria-label="YouTube">▶</a>
                </div>
            </div>
            <!-- Shop links -->
            <div>
                <h4>Cửa hàng</h4>
                <ul class="footer-links">
                    <li><a href="<?= e(url('index.php?cat=nam')) ?>">Đồng hồ Nam</a></li>
                    <li><a href="<?= e(url('index.php?cat=nu')) ?>">Đồng hồ Nữ</a></li>
                    <li><a href="<?= e(url('index.php?cat=unisex')) ?>">Đồng hồ Unisex</a></li>
                    <li><a href="<?= e(url('index.php')) ?>">Tất cả sản phẩm</a></li>
                </ul>
            </div>
            <!-- Account links -->
            <div>
                <h4>Tài khoản</h4>
                <ul class="footer-links">
                    <li><a href="<?= e(url('account.php')) ?>">Đơn hàng của tôi</a></li>
                    <li><a href="<?= e(url('cart.php')) ?>">Giỏ hàng</a></li>
                    <li><a href="<?= e(url('register.php')) ?>">Đăng ký</a></li>
                    <li><a href="<?= e(url('login.php')) ?>">Đăng nhập</a></li>
                </ul>
            </div>
            <!-- Contact -->
            <div class="footer-contact">
                <h4>Liên hệ</h4>
                <p>📞 Hotline: <strong style="color:rgba(255,255,255,.8)">1900 6868</strong></p>
                <p>🕐 8:00 – 21:00 mỗi ngày</p>
                <p>✉ support@thoigian.vn</p>
                <p>📍 123 Lê Lợi, Quận 1, TP.HCM</p>
            </div>
        </div>
    </div>
    <div class="wrap footer-bottom">
        <span>© <?= date('Y') ?> Thời Gian. Mọi quyền bảo lưu.</span>
        <span>Đổi trả 7 ngày · Bảo hành chính hãng · COD toàn quốc</span>
    </div>
</footer>
</body>
</html>
