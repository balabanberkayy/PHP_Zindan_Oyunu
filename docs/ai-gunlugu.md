# Yapay Zekâ Kullanım Günlüğü (`ai-gunlugu.md`)

**Proje:** Tohumlu Rastgele Zindan Keşif Oyunu  
**Aşama:** 1. Hafta (Projelendirme ve Tasarım)  

---

## 1. Hafta: Mimari ve Algoritma Danışmanlık Kayıtları

| Tarih | Danışılan Konu / İstem | Sağlanan Öneri / Çözüm | Karar ve Uygulama |
| :--- | :--- | :--- | :--- |
| **10.10.2026** | "Aşama 2 JSON ve Aşama 3 MySQL geçişini iş katmanında kod değiştirmeden nasıl sağlarız?" | `RunRepositoryInterface` arayüzü tanımlanarak `JsonRunRepository` ve `MySqlRunRepository` sınıflarının bu arayüzden türetilmesi önerildi. | `tasarim.md` belgesine **Repository Sınıf Şeması** eklendi. |
| **12.10.2026** | "Zindan haritasında erişilebilirlik (BFS) kontrolünde hangi yapı daha verimlidir?" | PHP'nin yerleşik `SplQueue` sınıfının FIFO işlemi yaptığı açıklandı. | BFS için `SplQueue` kullanımı standartlaştırıldı. |

## Aşama 2 – Veritabanısız Geliştirme, Hata Tespiti ve İyileştirmeler(Muhammet Ali Yavuz)

- **Tarih:** 25.11.2026
- **Amaç:** SDD ve SRS belgelerine uygun olarak PHP 8.2+ ve PSR-4 mimarisinde tohumlu zindan üretimi (`mt_srand`), BFS erişilebilirlik kontrolü (`SplQueue`), Fog of War maskelemesi, savaş mekaniği, JSON Repository ve AJAX tabanlı arayüzün geliştirilmesi; canlı testler sırasında tespit edilen mantık ve arayüz hatalarının giderilmesi.
- **Kullandığım İstem (Özet):** Tasarım (SDD) ve gereksinim (SRS) belgeleri paylaşılarak katmanlı yapıda çekirdek zindan motorunun, JSON repository katmanının, AJAX uç noktasının ve PHPUnit testlerinin oluşturulması istendi; ardından manuel testlerde bulunan iş mantığı ve arayüz hataları adım adım raporlanarak düzeltilmesi sağlandı.
- **Sonuç:** Tüm çekirdek algoritmalar, katmanlı mimari, 10 adet PHPUnit birim testi ve PHPStan statik analiz kontrolleri hatasız çalışır hale getirildi.

### Yapay Zekânın Ürettiği Kodda Yakaladığım Hatalar ve Yaptığım Düzeltmeler

1. **İstenmeyen Otomatik Kayıt ve "Kayıttan Devam Et" Butonunun İşlevsiz Kalması (`GameController.php`, `index.php`, `parca.php`, `game.php`):**
   - **Sorun:** İlk üretilen kodda oyun her hamlede otomatik kaydediliyor ve giriş yapıldığında kullanıcıya sorulmadan otomatik olarak kayıtlı oyun yükleniyordu. Ayrıca `save` uç noktasında CSRF doğrulaması eksikti ve kayıtlı oyun yokken "Kayıttan Devam Et" butonu pasif değildi.
   - **Çözüm:** Otomatik kayıt kaldırılarak yalnızca "Kaydet" butonuna basıldığında (CSRF doğrulamasıyla) `data/saved_games.json` dosyasına yazılması sağlandı. Giriş yapıldığında yeni oyun açılması, "Kayıttan Devam Et" butonunun ise yalnızca mevcut bir kayıt varsa aktif olması ve tıklandığında kayıtlı konumu yüklemesi sağlandı.

2. **Günlük Skor Tablosunda Aynı Oyuncunun Mükerrer Kayıtlarının Birikmesi (`JsonGameRepository.php`):**
   - **Sorun:** Aynı oyuncu gün içinde birden fazla oyun bitirdiğinde skor tablosunda her maçı ayrı satır olarak listeleniyordu.
   - **Çözüm:** `recordDailyScore()` ve `getDailyLeaderboard()` metodları güncellenerek her oyuncunun aynı gün içindeki yalnızca **en yüksek skorunun** tutulması ve güncellenmesi sağlandı.

3. **Admin Rolünde "Sil" Butonunun AJAX Yenilemesinde Kaybolması (`views/game.php`):**
   - **Sorun:** Sayfa ilk yüklendiğinde admin kullanıcısı için skor satırlarında görünen "Sil" butonu, 3 saniyede bir çalışan canlı skor tablosu AJAX polling (`setInterval`) döngüsü tabloyu yeniden çizdiğinde `-` karakteriyle ezilip kayboluyordu.
   - **Çözüm:** JavaScript tarafındaki `setInterval` şablonuna `isAdmin` kontrolü ve CSRF korumalı silme formu eklenerek butonun canlı yenilemelerde de kalıcı olması sağlandı.