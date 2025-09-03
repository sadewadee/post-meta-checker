# Post Meta Checker

Berikut dokumentasi penuh “Post Meta Checker” dengan pendekatan AJAX‑first (jQuery), REST hanya bila diperlukan, menampilkan semua meta (post, user, comment, term/CPT), membatasi edit ke meta yang boleh diubah, hanya admin dapat melihat, mendukung ekspor/impor, serta melarang penambahan dan penghapusan meta.[^1][^2][^3][^4][^5][^6][^7][^8][^9][^10]
Seluruh arsitektur mempertahankan kompatibilitas meta box di Block Editor dan Classic Editor, patuh WPCS, Settings API, i18n, dan kebijakan fallback jika REST dinonaktifkan oleh plugin keamanan.[^11][^12][^13][^14][^15]

## Header plugin

Header wajib agar terdeteksi WordPress dan menampilkan metadata plugin yang konsisten di daftar Plugins sesuai Plugin Handbook.[^16]
Gunakan kolom Plugin Name, Description, Version, Requires at least, Requires PHP, License, Text Domain, dan Domain Path sesuai kebutuhan.[^17]

```php
<?php
/**
 * Plugin Name: Post Meta Checker
 * Description: Viewer meta modern (AJAX + jQuery) dengan pencarian, read-only untuk meta protected/hidden, edit terbatas, ekspor/impor, admin-only, dan fallback bila REST dibatasi.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * License: GPL-3.0-or-later
 * Text Domain: morden-post-meta-viewer
 * Domain Path: /languages
 */
```

Format header di atas mengikuti spesifikasi “Header Requirements” yang dikenali WordPress agar kompatibel lintas lingkungan.[^16]

## Tujuan dan batasan

- Menampilkan semua meta untuk objek WordPress: post/CPT, user, comment, dan term, dengan filter/pencarian yang responsif.[^2][^3][^5][^1]
- Mengizinkan edit hanya untuk meta yang tidak protected/hidden dan telah diotorisasi, sambil melarang penambahan meta baru atau penghapusan meta yang sudah ada.[^18][^19]


## Akses dan izin

- Hanya Administrator yang dapat melihat UI plugin dan menggunakan fitur ekspor/impor dengan pemeriksaan `current_user_can( 'manage_options' )`.[^20]
- Pemeriksaan kapabilitas berbasis capability lebih andal daripada nama role agar aman terhadap kustomisasi role/capability.[^21]


## Arsitektur dan alur tinggi

- UI diposisikan sebagai meta box di konteks “normal” pada layar edit agar konsisten di Block Editor maupun Classic Editor.[^11]
- Data diambil terutama via admin‑ajax untuk bacaan lengkap dan penyimpanan, dengan opsi memakai REST hanya ketika tersedia dan relevan, serta fallback otomatis bila REST diblokir.[^10][^15]


## Visibilitas meta dan aturan edit

- Plugin menampilkan semua meta dengan `get_post_meta()`, `get_user_meta()`, `get_comment_meta()`, dan `get_term_meta()` untuk memastikan kelengkapan data.[^3][^5][^1][^2]
- Meta bertanda protected/hidden (konvensi awalan underscore) tetap ditampilkan namun bersifat read‑only dan tidak dapat diedit.[^19][^18]


## Larangan tambah/hapus meta

- Plugin tidak pernah memanggil fungsi penambahan seperti `add_post_meta()`/`add_user_meta()` maupun penghapusan seperti `delete_post_meta()` untuk menegakkan aturan tanpa buat/hapus meta.[^4][^7]
- Saat menyimpan, plugin hanya memperbarui meta yang sudah ada berdasarkan `metadata_exists()` agar tidak memicu pembuatan entri baru secara implisit oleh fungsi update.[^6][^22]


## Kompatibilitas REST dinonaktifkan

- Banyak instalasi menonaktifkan REST untuk pengunjung atau bahkan global melalui plugin/konfigurasi keamanan, sehingga endpoint `/wp-json` tidak dapat diakses.[^15][^23]
- Plugin mendeteksi ketersediaan REST saat runtime dan otomatis beralih sepenuhnya ke admin‑ajax ketika REST gagal untuk mencegah konflik dengan kebijakan keamanan.[^24][^10]


## Penempatan UI

- UI dirender melalui `add_meta_box()` dengan callback yang mencetak kontainer root dan markup tabel/form sederhana.[^11]
- Meta box kompatibel Gutenberg secara default, dan dapat menggunakan flags kompatibilitas bila dibutuhkan untuk kasus khusus.[^11]

```php
add_action( 'add_meta_boxes', 'mmv_add_metabox' );
function mmv_add_metabox() {
    add_meta_box(
        'mmv_viewer',
        __( 'Post Meta Checker', 'morden-post-meta-viewer' ),
        'mmv_render_mount',
        null,
        'normal',
        'high'
    );
}
function mmv_render_mount( $post ) {
    echo '<div id="mmv-root" data-post-id="' . esc_attr( $post->ID ) . '"></div>';
}
```

Pendekatan meta box menjaga UI konsisten di bawah area konten utama dan mudah di-enhance dengan jQuery.[^11]

## Enqueue dan deteksi runtime

- Enqueue skrip dan gaya hanya pada layar edit seperti `post.php`/`post-new.php`, serta lokalisasi `rest_url()`, nonce REST, URL admin‑ajax, dan nonce AJAX.[^8]
- Saat init, lakukan deteksi REST cepat dan simpan flag untuk memutuskan jalur penyimpanan (REST vs admin‑ajax).[^24]

```php
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) return;
    wp_enqueue_style( 'mmv-admin', plugins_url( 'assets/admin.css', __FILE__ ), [], '1.2.0' );
    wp_enqueue_script( 'mmv-admin', plugins_url( 'assets/admin.js', __FILE__ ), [ 'jquery' ], '1.2.0', true );
    wp_localize_script( 'mmv-admin', 'MMV', [
        'root'      => esc_url_raw( rest_url() ),
        'nonce'     => wp_create_nonce( 'wp_rest' ),
        'ajax'      => admin_url( 'admin-ajax.php' ),
        'ajaxNonce' => wp_create_nonce( 'mmv_ajax' ),
    ] );
} );
```

Lokalisasi data menyediakan URL REST, nonce REST, dan endpoint admin‑ajax yang dibutuhkan untuk panggilan aman di admin.[^8]

## JavaScript (jQuery + AJAX‑first)

- Implementasi UI berbasis HTML tabel sederhana dengan pencarian debounced dan kontrol input sesuai tipe nilai (text, number, checkbox, textarea JSON).[^8]
- Semua panggilan default ke admin‑ajax, dan hanya menggunakan REST jika tersedia serta relevan untuk memanfaatkan sanitasi/otorisasi meta terdaftar.[^25][^10]

```js
jQuery(function($){
  const $root = $('#mmv-root'); if(!$root.length) return;
  const postId = $root.data('post-id');
  let USE_REST = true;

  // Deteksi REST
  $.get(MMV.root).fail(()=>{ USE_REST = false; }).always(loadAll);

  function loadAll(){
    // 1) Ambil semua post meta via admin-ajax (read-only dasar)
    $.post(MMV.ajax, { action:'mmv_get_all_post_meta', _ajax_nonce: MMV.ajaxNonce, post_id: postId })
      .done(res => renderTable(res.meta || {}));

    // 2) Jika REST tersedia, overlay editability untuk meta terdaftar (opsional)
    if (USE_REST) {
      $.ajax({
        url: `${MMV.root}wp/v2/posts/${postId}?context=edit`,
        beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', MMV.nonce)
      }).done(data => markEditable(data.meta || {}));
    }
  }

  // Simpan inline via admin-ajax (utama); fallback REST opsional bila diperlukan
  $(document).on('change','.mmv-input', function(){
    const key = $(this).data('key');
    const type= $(this).data('type');
    const val = parseInput($(this), type);
    $.post(MMV.ajax, { action:'mmv_update_meta', _ajax_nonce: MMV.ajaxNonce, object_type:'post', object_id:postId, key:key, value: JSON.stringify(val) })
      .fail(()=> notifyError(key)).done(()=> notifySaved(key));
  });
});
```

Pola ini memaksimalkan admin‑ajax untuk operasi utama dan menggunakan REST secara opportunistic jika tersedia untuk melengkapi kemampuan edit yang aman.[^10][^25]

## Endpoint AJAX: baca meta

- Siapkan aksi AJAX untuk membaca semua meta setiap tipe objek dengan kapabilitas admin dan nonces untuk mencegah akses tidak sah.[^9][^26]
- Nilai yang tersimpan dapat berupa serialized; gunakan `maybe_unserialize()` saat mengumpulkan agar tampil manusiawi.[^3]

```php
add_action( 'wp_ajax_mmv_get_all_post_meta', function() {
    check_ajax_referer( 'mmv_ajax' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( [ 'message' => 'forbidden' ], 403 );
    $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    $raw = get_post_meta( $post_id ); $meta = [];
    foreach ( $raw as $k => $vals ) { $meta[ $k ] = count($vals)===1 ? maybe_unserialize($vals) : array_map('maybe_unserialize',$vals); }
    wp_send_json_success( [ 'meta' => $meta ] );
} );
```

Struktur serupa dapat dibuat untuk user (`get_user_meta()`), comment (`get_comment_meta()`), dan term (`get_term_meta()`) dengan parameter object_id yang sesuai.[^5][^1][^2]

## Endpoint AJAX: simpan meta (tanpa tambah/hapus)

- Simpan via admin‑ajax dengan aturan: admin‑only, tolak protected/hidden, update hanya jika key sudah ada (gunakan `metadata_exists()`), dan sanitasi nilai dengan `sanitize_meta()` sebelum update.[^27][^18][^6][^20]
- Gunakan `update_*_meta()` setelah sanitasi, dan hindari pemanggilan yang memicu pembuatan meta baru jika key belum ada.[^28][^29]

```php
add_action( 'wp_ajax_mmv_update_meta', function() {
    check_ajax_referer( 'mmv_ajax' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( [ 'message' => 'forbidden' ], 403 );

    $type = isset($_POST['object_type']) ? sanitize_key($_POST['object_type']) : '';
    $id   = isset($_POST['object_id']) ? (int) $_POST['object_id'] : 0;
    $key  = isset($_POST['key']) ? sanitize_key($_POST['key']) : '';
    $val  = isset($_POST['value']) ? json_decode( wp_unslash($_POST['value']), true ) : null;

    // Tolak meta protected/hidden (awalan _)
    if ( is_protected_meta( $key, $type ) ) wp_send_json_error( [ 'message' => 'protected' ], 403 );

    // Hanya update jika meta sudah ada agar tidak menambah key baru
    if ( ! metadata_exists( $type, $id, $key ) ) wp_send_json_error( [ 'message' => 'no-create' ], 409 );

    // Sanitasi via API meta (hormati filter/registrasi meta)
    $clean = sanitize_meta( $key, $val, $type );

    $ok = false;
    if     ( 'post'    === $type ) $ok = ( false !== update_post_meta( $id, $key, $clean ) );
    elseif ( 'user'    === $type ) $ok = ( false !== update_user_meta( $id, $key, $clean ) );
    elseif ( 'comment' === $type ) $ok = ( false !== update_comment_meta( $id, $key, $clean ) );
    elseif ( 'term'    === $type ) $ok = ( false !== update_term_meta( $id, $key, $clean ) );

    if ( ! $ok ) wp_send_json_error( [ 'message' => 'update-failed' ], 500 );
    wp_send_json_success( [ 'updated' => true ] );
} );
```

Fungsi `metadata_exists()` mencegah “update” menciptakan entri meta baru, sedangkan `sanitize_meta()` menerapkan sanitasi sesuai kunci/meta type yang terdaftar.[^6][^27]

## Jalur REST (opsional, bila tersedia)

- Untuk meta yang terdaftar `show_in_rest: true`, penyimpanan dapat menggunakan REST dengan header `X‑WP‑Nonce` agar otorisasi mengikuti kebijakan REST, tetapi hanya dipakai jika REST tidak diblokir.[^30][^25]
- Deteksi REST dilakukan ringan di awal, dan UI memberi tahu jika beralih ke mode AJAX penuh demi kompatibilitas keamanan.[^15][^24]


## Ekspor dan impor meta

- Ekspor menyediakan JSON dari seluruh meta untuk objek saat ini (post/user/comment/term) agar transparan dan mudah versi kontrol/manual audit.[^8]
- Impor menerapkan aturan yang sama: admin‑only, meta protected/hidden ditolak, hanya memperbarui key yang sudah ada, sanitasi via `sanitize_meta()`, tanpa operasi tambah/hapus.[^20][^27]

```php
// Ekspor
add_action( 'wp_ajax_mmv_export_meta', function(){
    check_ajax_referer('mmv_ajax');
    if ( ! current_user_can('manage_options') ) wp_send_json_error(['message'=>'forbidden'],403);
    $type = sanitize_key($_POST['object_type']); $id = (int) $_POST['object_id'];
    $get  = function($t,$i){ return 'post'===$t? get_post_meta($i):('user'===$t? get_user_meta($i):('comment'===$t? get_comment_meta($i):get_term_meta($i))); };
    $raw  = $get($type,$id); $meta = [];
    foreach($raw as $k=>$vals){ $meta[$k] = count($vals)===1 ? maybe_unserialize($vals) : array_map('maybe_unserialize',$vals); }
    wp_send_json_success([ 'type'=>$type, 'id'=>$id, 'meta'=>$meta ]);
});

// Impor (JSON payload langsung)
add_action( 'wp_ajax_mmv_import_meta', function(){
    check_ajax_referer('mmv_ajax');
    if ( ! current_user_can('manage_options') ) wp_send_json_error(['message'=>'forbidden'],403);
    $type = sanitize_key($_POST['object_type']); $id = (int) $_POST['object_id'];
    $data = json_decode( wp_unslash($_POST['payload'] ?? ''), true );
    if ( ! is_array($data) ) wp_send_json_error(['message'=>'bad-payload'],400);

    $updated = [];
    foreach( $data as $key => $value ){
        $key = sanitize_key($key);
        if ( is_protected_meta($key, $type) ) continue;
        if ( ! metadata_exists($type, $id, $key) ) continue;
        $clean = sanitize_meta($key, $value, $type);
        $ok = false;
        if ('post'===$type)    $ok = ( false !== update_post_meta($id,$key,$clean) );
        if ('user'===$type)    $ok = ( false !== update_user_meta($id,$key,$clean) );
        if ('comment'===$type) $ok = ( false !== update_comment_meta($id,$key,$clean) );
        if ('term'===$type)    $ok = ( false !== update_term_meta($id,$key,$clean) );
        if ( $ok ) $updated[] = $key;
    }
    wp_send_json_success([ 'updated'=>$updated ]);
});
```

Untuk impor berbasis berkas, gunakan `wp_handle_upload()` dengan validasi MIME lalu baca konten JSON sebelum menjalankan logika impor yang sama.[^31]

## Desain UI/UX modern

- Gunakan UI Clean dan Modern : tabel bersih, zebra strip, padding memadai, focus ring jelas, dan navigasi keyboard, dengan kontrol tipe input sesuai data.[^32]
- Pencarian dengan debounce, indikator loading, dan notifikasi keberhasilan/gagal yang bisa dibaca screen reader meningkatkan aksesibilitas dan kejelasan.[^32]

Contoh markup:

```html
<div class="mmv-toolbar">
  <input id="mmv-search" type="search" placeholder="Cari meta key atau value..." />
  <label><input type="checkbox" id="mmv-hide-underscored" /> Sembunyikan meta _</label>
  <label><input type="checkbox" id="mmv-only-editable" /> Hanya yang editable</label>
</div>
<table class="mmv-table">
  <thead><tr><th>Meta Key</th><th>Value</th></tr></thead>
  <tbody id="mmv-rows"><tr><td colspan="2">Loading…</td></tr></tbody>
</table>
```

Mengikuti pola komponen admin memastikan keterbiasaan pemakai dan aksesibilitas yang baik tanpa dependensi UI eksternal.[^32]

## Settings minimal (opsional)

- Halaman Settings menggunakan Settings API untuk opsi seperti “Force AJAX‑only mode” sebagai override manual di instalasi yang memblokir REST.[^13]
- Settings API menyediakan validasi, nonce, dan batasan `manage_options` secara konsisten di admin.[^13]

```php
add_action('admin_menu', function(){
  add_options_page(__('Meta Viewer','morden-post-meta-viewer'), __('Meta Viewer','morden-post-meta-viewer'), 'manage_options', 'mmv', 'mmv_render_settings');
});
add_action('admin_init', function(){
  register_setting('mmv_group','mmv_force_ajax',['type'=>'boolean','sanitize_callback'=>'rest_sanitize_boolean']);
  add_settings_section('mmv_main',__('General','morden-post-meta-viewer'),'__return_null','mmv');
  add_settings_field('mmv_force_ajax',__('Force AJAX-only','morden-post-meta-viewer'),function(){
    $v = (bool) get_option('mmv_force_ajax', false);
    echo '<label><input type="checkbox" name="mmv_force_ajax" value="1" '.checked($v,true,false).' /> ' . esc_html__('Always use admin-ajax','morden-post-meta-viewer') . '</label>';
  },'mmv','mmv_main');
});
```

Dengan Settings API, pembatasan akses admin dan proses simpan opsi lebih aman dan konsisten.[^13]

## Keamanan

- Verifikasi nonce untuk tiap request AJAX dengan `check_ajax_referer()` dan batasi akses ke admin menggunakan capability check yang tepat.[^9][^20]
- Sanitasi, validasi, dan escape dilakukan sesuai konteks, termasuk memanfaatkan `sanitize_meta()` agar sesuai dengan registrasi meta dan filter sanitasi.[^33][^27]


## i18n dan pemuatan teks

- Gunakan fungsi i18n (`__`, `_e`, `esc_html__`) secara konsisten dan panggil `load_plugin_textdomain()` untuk memuat terjemahan dari `/languages`.[^14][^34]
- Text domain di kode harus sama dengan header plugin agar string dapat ditemukan oleh sistem penerjemahan.[^14]


## Standar kode

- Terapkan WordPress Coding Standards (WPCS) via PHPCS untuk menjaga konsistensi gaya dan kualitas sebelum rilis.[^12]
- Dokumentasikan fungsi berawalan `mmv_` dengan phpDoc singkat dan uji otomatis di CI agar pelanggaran WPCS terdeteksi dini.[^35]


## Kompatibilitas REST diblokir

- Jika filter atau plugin menonaktifkan REST (misalnya melalui kebijakan keamanan), fallback admin‑ajax memastikan fitur tetap berfungsi di admin.[^23][^15]
- Deteksi REST non‑aktif dilakukan via request ringan ke indeks REST, dan UI menampilkan pesan “mode AJAX” saat fallback diterapkan.[^24]


## Checklist uji

- Admin‑only: halaman dan endpoint menolak non‑admin melalui `manage_options`.[^20]
- Read‑only untuk meta protected/hidden (awalan `_`) di semua tipe objek.[^18]
- Hanya update meta yang sudah ada berdasarkan `metadata_exists()` dan sanitasi `sanitize_meta()`.[^27][^6]
- Tidak ada pemanggilan fungsi tambah/hapus meta, hanya update yang memenuhi syarat.[^7][^4]
- Fallback penuh ke admin‑ajax saat REST tidak tersedia/ditolak, dengan nonce valid.[^9][^10]
