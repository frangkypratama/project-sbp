<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', kantor('nama_aplikasi'))</title>
    <link rel="icon" href="{{ kantor()->logoUrl() }}">
    <link rel="stylesheet" href="{{ asset('vendor/coreui-icons-2.1.0/css/free.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/coreui-icons-2.1.0/css/brand.min.css') }}">

    {{-- Library pihak ketiga disimpan lokal di public/vendor (aplikasi tetap jalan tanpa internet) --}}
    <link rel="stylesheet" href="{{ asset('vendor/select2-4.1.0-rc.0/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap-5-theme-1.3.0/select2-bootstrap-5-theme.min.css') }}">

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>

<body>

    {{-- SIDEBAR --}}
    @include('layouts.sidebar')

    {{-- WRAPPER --}}
    <div class="wrapper d-flex flex-column min-vh-100 bg-light">

        {{-- HEADER --}}
        @include('layouts.header')

        {{-- BODY --}}
        <div class="body flex-grow-1">

            {{-- MAIN CONTENT --}}
            <main class="content px-4">
                {{-- Session Alerts --}}
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-coreui-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('password_awal'))
                    @php($pa = session('password_awal'))
                    <div class="alert alert-info" role="alert">
                        <strong>Password awal untuk {{ $pa['nama'] }} (NIP {{ $pa['nip'] }}):</strong>
                        <code class="fs-5 ms-1 user-select-all">{{ $pa['password'] }}</code>
                        <div class="small mt-1">Catat dan serahkan langsung ke yang bersangkutan. Password ini hanya ditampilkan sekali dan wajib diganti saat login pertama.</div>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-coreui-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        {{ session('warning') }}
                        <button type="button" class="btn-close" data-coreui-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-coreui-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                
                @yield('content')
            </main>

        </div>

        {{-- FOOTER --}}
        @include('layouts.footer')

    </div>
    
    {{-- Universal Delete Confirmation Modal --}}
    <div class="modal fade" id="deleteConfirmationModal" tabindex="-1" aria-labelledby="deleteConfirmationModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteConfirmationModalLabel">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-coreui-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Apakah Anda yakin ingin menghapus data ini?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-coreui-dismiss="modal">Batal</button>
                    <form id="deleteForm" method="POST" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/jquery-3.5.1/jquery.slim.min.js') }}"></script>
    <script src="{{ asset('vendor/select2-4.1.0-rc.0/select2.min.js') }}"></script>

    <script>
        /**
         * Helper global untuk field "Negara Asal" (select2 dengan pencarian).
         * Daftar nama negara (Bahasa Indonesia) dari i18n-iso-countries (salinan lokal),
         * di-cache sekali lalu dipakai ulang untuk setiap select yang dirender secara dinamis.
         */
        window.NegaraAsalHelper = (function ($) {
            var countriesPromise = null;

            function loadCountries() {
                if (!countriesPromise) {
                    countriesPromise = fetch(@json(asset('vendor/i18n-iso-countries-7.14.0/id.json')))
                        .then(function (res) { return res.json(); })
                        .then(function (json) {
                            var countries = Object.values(json.countries).sort(function (a, b) {
                                return a.localeCompare(b, 'id');
                            });
                            // Indonesia ditaruh paling atas karena barang pencacahan mayoritas berasal dari sini.
                            var idxIndonesia = countries.indexOf('Indonesia');
                            if (idxIndonesia > -1) {
                                countries.splice(idxIndonesia, 1);
                                countries.unshift('Indonesia');
                            }
                            return countries;
                        })
                        .catch(function (err) {
                            console.error('Gagal memuat daftar negara:', err);
                            return [];
                        });
                }
                return countriesPromise;
            }

            function init(scope) {
                scope = scope || document;
                var selects = scope.querySelectorAll('select.negara-asal-select:not(.negara-asal-ready)');
                if (!selects.length) return;

                loadCountries().then(function (countries) {
                    selects.forEach(function (select) {
                        select.classList.add('negara-asal-ready');
                        var selected = select.getAttribute('data-selected') || '';
                        countries.forEach(function (nama) {
                            select.appendChild(new Option(nama, nama, false, nama === selected));
                        });

                        var $select = $(select);
                        var $modal = $select.closest('.modal');
                        $select.select2({
                            theme: 'bootstrap-5',
                            placeholder: 'Pilih Negara Asal',
                            width: '100%',
                            dropdownParent: $modal.length ? $modal : undefined
                        });
                    });
                });
            }

            return { init: init };
        })(jQuery);
    </script>

    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var deleteConfirmationModal = document.getElementById('deleteConfirmationModal');
            if (deleteConfirmationModal) {
                deleteConfirmationModal.addEventListener('show.coreui.modal', function (event) {
                    var button = event.relatedTarget;
                    var url = button.getAttribute('data-url');
                    var form = document.getElementById('deleteForm');
                    form.setAttribute('action', url);
                });
            }
        });
    </script>

</body>
</html>
