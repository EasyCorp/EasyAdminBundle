<?php

return [
    'page_title' => [
        'dashboard' => 'Kontrol Paneli',
        'detail' => '%entity_label_singular% <small>(#%entity_short_id%)</small>',
        'edit' => '%entity_label_singular% Düzenle',
        'index' => '%entity_label_plural%',
        'new' => '%entity_label_singular% Oluştur',
        'exception' => 'Hata|Hatalar',
    ],

    'datagrid' => [
        'hidden_results' => 'Yeterli izniniz olmadığı için bazı sonuçlar görüntülenemiyor',
        'no_results' => 'Sonuç bulunamadı.',
        'sort' => 'Sırala',
        'sort_by' => 'Şuna göre sırala',
    ],

    'paginator' => [
        'first' => 'İlk',
        'previous' => 'Önceki',
        'next' => 'Sonraki',
        'last' => 'Son',
        'counter' => '<strong>%results%</strong> öğeden <strong>%start%</strong> - <strong>%end%</strong> arası',
        'results' => '{0} Sonuç yok|{1} <strong>1</strong> sonuç|]1,Inf] <strong>%count%</strong> sonuç',
        'label' => 'Sayfalandırma',
        'more_pages' => 'Daha fazla sayfa',
    ],

    'rating' => [
        'label' => 'Değerlendirme',
        'value' => '%max% üzerinden %value%',
    ],

    'breadcrumb' => [
        'label' => 'İçerik haritası',
        'more_levels' => 'Diğer düzeyler',
    ],

    'label' => [
        'true' => 'Evet',
        'false' => 'Hayır',
        'empty' => 'Boş',
        'null' => 'Değer yok',
        'loading' => 'Yükleniyor',
        'object' => 'PHP nesnesi',
        'inaccessible' => 'Erişilemez',
        'inaccessible.explanation' => 'Bu alanın getter metodu yok veya alan public olarak tanımlanmamış.',
        'form.empty_value' => 'Boş',
    ],

    'field' => [
        'code_editor.view_code' => 'Kodu görüntüle',
        'text_editor.view_content' => 'İçeriği görüntüle',
    ],

    'steps' => [
        'status.complete' => 'Tamamlandı',
        'status.current' => 'Geçerli adım',
        'status.upcoming' => 'Bekliyor',
    ],

    'action' => [
        'entity_actions' => 'İşlemler',
        'new' => '%entity_label_singular% Oluştur',
        'search' => 'Ara',
        'detail' => 'Göster',
        'edit' => 'Düzenle',
        'delete' => 'Sil',
        'cancel' => 'İptal',
        'index' => 'Listeye dön',
        'deselect' => 'Seçimi kaldır',
        'add_new_item' => 'Yeni öğe ekle',
        'remove_item' => 'Öğeyi sil',
        'choose_file' => 'Dosya seç',
        'close' => 'Kapat',
        'download' => 'İndir',
        'copy' => 'Kopyala',
        'copied' => 'Kopyalandı',
        'copy_failed' => 'Kopyalanamadı',
        'create' => 'Oluştur',
        'create_and_add_another' => 'Oluştur ve yeni bir öğe ekle',
        'create_and_continue' => 'Oluştur ve düzenlemeye devam et',
        'save' => 'Kaydet',
        'save_and_continue' => 'Kaydet ve düzenlemeye devam et',
        'toggle_dropdown' => 'Açılır menüyü aç/kapat',
        'toggle_navigation' => 'Gezinmeyi aç/kapat',
        'show_help' => 'Yardımın tamamını göster',
    ],

    'batch_action_modal' => [
        'title' => 'Seçilen %num_items% öğeye "%action_name%" işlemini uygulamak istediğinizden emin misiniz?',
        'content' => 'Bu işlem geri alınamaz.',
        'action' => 'İlerle',
    ],

    'delete_modal' => [
        'title' => 'Bu öğeyi silmek istediğinize emin misiniz?',
        'content' => 'Bu işlem geri alınamaz.',
    ],

    'action_confirmation_modal' => [
        'title' => '"%action_name%" işlemini gerçekleştirmek istediğinizden emin misiniz?',
        'action' => 'Onayla',
    ],

    'filter' => [
        'title' => 'Filtreler',
        'button.clear' => 'Temizle',
        'button.apply' => 'Uygula',
        'label.is_equal_to' => 'Eşittir',
        'label.is_not_equal_to' => 'Eşit değildir',
        'label.is_greater_than' => 'Büyüktür',
        'label.is_greater_than_or_equal_to' => 'Büyüktür veya eşittir',
        'label.is_less_than' => 'Küçüktür',
        'label.is_less_than_or_equal_to' => 'Küçüktür veya eşittir',
        'label.is_between' => 'arasında',
        'label.contains' => 'Metin şunları içeriyor',
        'label.contains_all' => 'Metin bunların hepsini içeriyor',
        'label.not_contains' => 'Metin şunları içermiyor',
        'label.starts_with' => 'Metin şununla başlıyor',
        'label.ends_with' => 'Metin şununla bitiyor',
        'label.exactly' => 'Metin aynı',
        'label.not_exactly' => 'Metin aynı değil',
        'label.is_same' => 'Aynı',
        'label.is_not_same' => 'Aynı değil',
        'label.is_after' => 'Tarihinden sonra',
        'label.is_after_or_same' => 'Tarihi ve sonrası',
        'label.is_before' => 'Tarihinden önce',
        'label.is_before_or_same' => 'Tarihi ve öncesi',
    ],

    'form' => [
        'are_you_sure' => 'Formdaki değişiklikleri kaydetmediniz.',
        'tab.error_badge_title' => 'Bir geçersiz girdi|%count% geçersiz girdi',
        'slug.confirm_text' => 'Slug değerini değiştirirseniz, diğer sayfalardaki bağlantıları bozabilirsiniz.',
        'slug.lock' => 'Slug değerini kilitle',
    ],

    'user' => [
        'logged_in_as' => 'Kullanıcı : ',
        'unnamed' => 'İsimsiz Kullanıcı',
        'anonymous' => 'Anonim Kullanıcı',
        'sign_out' => 'Çıkış',
        'exit_impersonation' => 'Kendi hesabına dön',
    ],

    'settings' => [
        'appearance' => [
            'label' => 'Görünüş',
            'light' => 'Açık',
            'dark' => 'Koyu',
            'auto' => 'Otomatik',
        ],
        'locale' => 'Dil',
        'label' => 'Ayarlar',
    ],

    'layout' => [
        'collapse' => 'Daralt',
        'expand' => 'Genişlet',
    ],

    'login_page' => [
        'username' => 'Kullanıcı adı',
        'password' => 'Şifre',
        'sign_in' => 'Giriş yap',
        'forgot_password' => 'Parolanızı mı unuttunuz?',
        'remember_me' => 'Beni hatırla',
    ],

    'exception' => [
        'entity_not_found' => 'Bu öğe artık mevcut değil.',
        'entity_remove' => 'Diğer öğeler buna bağlı olduğu için bu öğe silinemiyor.',
        'forbidden_action' => 'İstenen eylem bu öğe üzerinde gerçekleştirilemez.',
        'insufficient_entity_permission' => 'Bu öğeye erişim izniniz yok.',
        'general' => 'İsteğiniz işlenirken bir hata oluştu.',
        'general_403' => 'Bu işlemi gerçekleştirmek için izniniz yok.',
        'general_404' => 'İstenen sayfa bulunamadı.',
        'general_500' => 'İsteğiniz işlenirken dahili bir hata oluştu.',
    ],

    'file_upload' => [
        'add_file' => 'Dosya ekle',
        'add_files' => 'Dosyalar ekle',
        'clear_all' => 'Tümünü temizle',
    ],

    'autocomplete' => [
        'no-results-found' => 'Sonuç bulunamadı',
        'no-more-results' => 'Daha fazla sonuç yok',
        'loading-more-results' => 'Daha fazla sonuç yükleniyor…',
    ],
];
