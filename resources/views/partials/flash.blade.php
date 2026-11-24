@if(session('success') || session('error') || $errors->any())
    <div id="flash" data-dismiss-after="20000" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 no-print transition-opacity duration-500" role="status">
        @if(session('success'))
            <div class="flex items-start gap-2.5 bg-emerald-50 border border-emerald-300 text-emerald-800 rounded-xl px-4 py-3 text-sm mb-2">
                <i class="fa-solid fa-circle-check mt-0.5" aria-hidden="true"></i><span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="flex items-start gap-2.5 bg-rose-50 border border-rose-300 text-rose-700 rounded-xl px-4 py-3 text-sm mb-2" role="alert">
                <i class="fa-solid fa-triangle-exclamation mt-0.5" aria-hidden="true"></i><span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="bg-rose-50 border border-rose-300 text-rose-700 rounded-xl px-4 py-3 text-sm mb-2" role="alert">
                <div class="font-semibold mb-1"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Periksa kembali isian Anda:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
