<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Mang Takyu</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }

        /* Fix Chrome autofill white/dark background */
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px rgba(0,0,0,0.4) inset !important;
            -webkit-text-fill-color: #ffffff !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>

<body class="min-h-screen bg-[#0B0B0B] relative overflow-x-hidden overflow-y-auto">

    {{-- Red glow --}}
    <div class="absolute -top-40 -left-40 w-96 h-96 rounded-full bg-[#E31E24]/30 blur-3xl"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 rounded-full bg-[#F5A623]/20 blur-3xl"></div>

    <div class="relative min-h-screen flex items-center justify-center px-4 py-10">

        <div class="w-full max-w-sm">

            {{-- Logo --}}
            <div class="flex flex-col items-center mb-6">
                <div class="w-40 h-40 rounded-3xl overflow-hidden ring-4 ring-[#E31E24] shadow-2xl shadow-red-900/50 bg-white p-2 flex items-center justify-center">
                    <img src="{{ asset('images/mang-takyu-logo.png') }}"
                         alt="Mang Takyu"
                         class="w-full h-full object-contain">
                </div>
                <h1 class="mt-4 text-2xl font-extrabold text-white tracking-widest">MANG TAKYU</h1>
                <p class="text-xs uppercase tracking-widest text-[#F5A623] mt-1">
                    Management System
                </p>
            </div>

            {{-- Card --}}
            <div class="rounded-2xl bg-white/[0.04] backdrop-blur-xl border border-white/10 p-8 shadow-2xl">

                @if ($errors->any())
                    <div class="mb-5 rounded-lg bg-red-500/20 border border-red-500/40 px-4 py-3 text-sm text-red-100 text-center">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4" autocomplete="off">

                    @csrf

                    {{-- Chrome autofill decoy fields --}}
                    <input type="text"     name="fakeusernameremembered" style="display:none">
                    <input type="password" name="fakepasswordremembered" style="display:none">

                    <div>
                        <label for="email" class="block text-xs uppercase tracking-wider text-white/60 mb-2">Email</label>
                        <input id="email" name="email" type="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="off"
                               class="w-full rounded-lg bg-black/40 border border-white/10 px-4 py-3 text-white
                                      placeholder:text-white/30 focus:outline-none focus:ring-2
                                      focus:ring-[#E31E24] focus:border-[#E31E24] transition"
                               placeholder="Enter your email">
                    </div>

                    {{-- PASSWORD INPUT NGA NAAY SHOW/HIDE TOGGLE --}}
                    <div>
                        <label for="password" class="block text-xs uppercase tracking-wider text-white/60 mb-2">Password</label>
                        <div class="relative">
                            <input id="password" name="password" type="password"
                                   required
                                   autocomplete="new-password"
                                   class="w-full rounded-lg bg-black/40 border border-white/10 px-4 py-3 pr-12 text-white
                                          placeholder:text-white/30 focus:outline-none focus:ring-2
                                          focus:ring-[#E31E24] focus:border-[#E31E24] transition"
                                   placeholder="Enter your password">
                            
                            <!-- Toggle Button (Icon sa Mata) -->
                            <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-4 flex items-center text-white/60 hover:text-white focus:outline-none">
                                
                                <!-- Eye Icon (Naka-open) - Gitagoan ni nato daan (hidden) -->
                                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5 hidden">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                
                                <!-- Eye Slash Icon (Naka-takip) - Kini ang mugawas daan kay gitago ang password -->
                                <svg id="eyeSlashIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                                
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <label class="flex items-center gap-2 text-white/70 cursor-pointer">
                            <input type="checkbox" name="remember" value="1"
                                   class="h-4 w-4 rounded border-white/20 bg-black/40 text-[#E31E24] focus:ring-[#E31E24]">
                            Remember me
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-[#E31E24] hover:bg-[#c41a1f] py-3.5 font-bold
                                   tracking-widest text-white transition shadow-lg shadow-red-900/40">
                        LOGIN
                    </button>
                </form>
            </div>

            <p class="mt-4 text-center text-xs text-white/30">
                &copy; {{ date('Y') }} Mang Takyu · Arellano St., Tagum City
            </p>
        </div>
    </div>

    @if(config('deployment.commit'))
        <div class="fixed bottom-2 inset-x-0 text-center text-xs text-white/50">
            Deployed commit {{ substr(config('deployment.commit'), 0, 7) }}
        </div>
    @endif

    {{-- SCRIPT PARA MO-TOGGLE SA PASSWORD --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const eyeSlashIcon = document.getElementById('eyeSlashIcon');

            togglePassword.addEventListener('click', function() {
                // Ilisan ang type (password <-> text)
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // I-toggle ang visibility sa duha ka SVG icons
                eyeIcon.classList.toggle('hidden');
                eyeSlashIcon.classList.toggle('hidden');
            });
        });
    </script>
</body>
</html>
