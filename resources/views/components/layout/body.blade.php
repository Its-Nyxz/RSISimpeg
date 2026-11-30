<!DOCTYPE html>
<html lang="en">
<x-head />


<body class="min-h-screen bg-no-repeat bg-center bg-cover"
    style="background-image: url('{{ asset('img/bg-login.png') }}');">
    {{-- <x-navbar />
    <x-sidebar /> --}}
    <livewire:navbar />
    <livewire:sidebar />
    <div class="container ps-10 pt-[7rem] sm:ps-[20rem] max-w-[90%] sm:max-w-[96%] md:max-w-[98%] text-gray-800">
        {{ $slot }}
    </div>
    @stack('html')
</body>

@if (session('success'))
    <script>
        (function() {
            const run = () => {
                if (typeof window.feedback === 'function') {
                    window.feedback('Berhasil', "{{ session('success') }}", 'success');
                } else if (typeof feedback === 'function') {
                    feedback('Berhasil', "{{ session('success') }}", 'success');
                }
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', run);
            } else {
                run();
            }
        })();
    </script>
@endif
@if (session('error'))
    <script>
        (function() {
            const run = () => {
                if (typeof window.feedback === 'function') {
                    window.feedback('Gagal', "{{ session('error') }}", 'error');
                } else if (typeof feedback === 'function') {
                    feedback('Gagal', "{{ session('error') }}", 'error');
                }
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', run);
            } else {
                run();
            }
        })();
    </script>
@endif
@stack('scripts')

</html>
