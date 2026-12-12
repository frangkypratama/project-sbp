{{--
    Menyisipkan PhotoUploadField langsung ke halaman, dibaca dari resources/js.
    Sengaja tidak memakai <script src>: di hosting dengan folder web terpisah dari aplikasi,
    file di public/ tidak ikut ter-deploy sehingga 404 dan foto tidak tampil/terunggah.
--}}
<script>{!! file_get_contents(resource_path('js/photo-upload.js')) !!}</script>
