<div class="p-4 space-y-6">  
  
    <div class="flex justify-between items-center mb-5">  
  
        <h1 class="text-2xl font-bold text-success-700">  
            Upload Dokumen  
        </h1>  
  
        <a  
            href="{{ route('userprofile.index') }}"  
            class="flex items-center bg-success-700 text-white font-medium rounded-lg px-4 py-2 hover:bg-success-800 focus:ring-4 focus:outline-none focus:ring-success-300"  
        >  
            <i class="fa-solid fa-arrow-left mr-2"></i>  
            Kembali  
        </a>  
  
    </div>  
  
    @if (session()->has('success'))  
  
        <div class="p-2 bg-success-200 text-success-800 rounded">  
            {{ session('success') }}  
        </div>  
  
    @endif  
  
    @if (session()->has('error'))  
  
        <div class="p-2 bg-red-200 text-red-800 rounded">  
            {{ session('error') }}  
        </div>  
  
    @endif  

    {{-- Pilihan Karyawan (Khusus Role dengan Permission upload-kelengkapan-karyawan) --}}
    @if ($canUploadOthers)
        <div class="p-4 bg-emerald-50 border border-emerald-300 rounded-xl shadow-xs">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="p-2.5 bg-emerald-600 text-white rounded-lg flex-shrink-0 mt-0.5">
                        <i class="fa-solid fa-users-gear text-lg"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">
                                Mode Kelengkapan Karyawan
                            </span>
                        </div>
                        <h3 class="font-extrabold text-gray-900 text-sm md:text-base mt-1">
                            Upload Berkas Atas Nama Karyawan
                        </h3>
                        <p class="text-xs text-gray-600 mt-0.5">
                            Pilih karyawan untuk membantu mengunggah dokumen kelengkapan mereka.
                        </p>
                    </div>
                </div>
                <div class="w-full md:w-80">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Pilih Karyawan:
                    </label>
                    <select wire:model.live="target_user_id" class="w-full border border-emerald-400 rounded-lg p-2.5 text-sm bg-white focus:ring-2 focus:ring-emerald-500 font-medium">
                        <option value="{{ auth()->id() }}">-- Diri Sendiri ({{ auth()->user()->name }}) --</option>
                        @foreach ($accessibleUsers as $u)
                            @if ($u->id !== auth()->id())
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->unitKerja?->nama ?? 'Tanpa Unit' }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($targetUser->id !== auth()->id())
                <div class="mt-3 pt-3 border-t border-emerald-200 flex items-center justify-between text-xs text-emerald-900">
                    <div class="flex items-center gap-1.5 font-semibold">
                        <i class="fa-solid fa-user-check text-emerald-600"></i>
                        <span>Target Upload: <strong>{{ $targetUser->name }}</strong> ({{ $targetUser->unitKerja?->nama ?? 'Tanpa Unit' }})</span>
                    </div>
                    <button type="button" wire:click="$set('target_user_id', {{ auth()->id() }})" class="text-emerald-700 hover:text-emerald-900 underline font-medium cursor-pointer">
                        Kembalikan ke Akun Saya
                    </button>
                </div>
            @endif
        </div>
    @endif  
  
    <div class="space-y-4">  
  
        <div class="flex flex-col gap-2">  
  
            <label>  
                Jenis Dokumen  
            </label>  
  
            <select  
                wire:model.live="jenis_file_id"  
                class="border rounded p-2"  
            >  
  
                <option value="">  
                    -- Pilih Dokumen --  
                </option>  
  
                @foreach ($jenisFiles as $jenis)  
  
                    <option value="{{ $jenis->id }}">  
                        {{ $jenis->name }}  
                    </option>  
  
                @endforeach  
  
            </select>  
  
            @error('jenis_file_id')  
                <span class="text-xs text-red-500">  
                    {{ $message }}  
                </span>  
            @enderror  
  
        </div>  
  
        <div class="flex flex-col gap-2">  
  
            <label>  
                Upload File  
            </label>  
  
            <input  
                type="file"  
                wire:model.live="file"  
                class="border rounded p-2"  
            />  
  
            <div  
                wire:loading  
                wire:target="file"  
                class="text-blue-600 text-sm"  
            >  
                File sedang diproses...  
            </div>  
  
            @error('file')  
                <span class="text-xs text-red-500">  
                    {{ $message }}  
                </span>  
            @enderror  
  
        </div>  
  
        {{-- SIP / STR --}}  
        @if ($isSipStr)  
  
            <div class="flex flex-col gap-2">  
  
                <label>  
                    Tanggal Mulai  
                </label>  
  
                <input  
                    type="date"  
                    wire:model.live="mulai"  
                    class="border rounded p-2"  
                />  
  
                @error('mulai')  
  
                    <span class="text-red-600 text-sm">  
                        {{ $message }}  
                    </span>  
  
                @enderror  
  
                <label>  
                    Tanggal Selesai  
                </label>  
  
                <input  
                    type="date"  
                    wire:model.live="selesai"  
                    class="border rounded p-2"  
                />  
  
                @error('selesai')  
  
                    <span class="text-red-600 text-sm">  
                        {{ $message }}  
                    </span>  
  
                @enderror  
  
            </div>  
  
        {{-- SERTIFIKAT PELATIHAN --}}  
        @elseif ($pelatihan)  
  
            <div class="flex flex-col gap-2">  
  
                <label>  
                    Tanggal Mulai  
                </label>  
  
                <input  
                    type="date"  
                    wire:model.live="mulai"  
                    class="border rounded p-2"  
                />  
  
                @error('mulai')  
  
                    <span class="text-red-600 text-sm">  
                        {{ $message }}  
                    </span>  
  
                @enderror  
  
                <label>  
                    Tanggal Selesai  
                </label>  
  
                <input  
                    type="date"  
                    wire:model.live="selesai"  
                    class="border rounded p-2"  
                />  
  
                @error('selesai')  
  
                    <span class="text-red-600 text-sm">  
                        {{ $message }}  
                    </span>  
  
                @enderror  
  
                <label>  
                    Jumlah Jam  
                </label>  
  
                <input  
                    type="number"  
                    wire:model.live="jumlah_jam"  
                    class="border rounded p-2"  
                />  
  
                @error('jumlah_jam')  
  
                    <span class="text-red-600 text-sm">  
                        {{ $message }}  
                    </span>  
  
                @enderror  
  
            </div>  
  
        @endif  
  
        <button  
            type="button"  
            wire:click="save"  
            wire:loading.attr="disabled"  
            wire:target="save,file"  
            class="bg-success-600 text-white px-4 py-2 rounded hover:bg-success-700 transition mt-4"  
        >  
  
            <span  
                wire:loading.remove  
                wire:target="save"  
            >  
                Upload  
            </span>  
  
            <span  
                wire:loading  
                wire:target="save"  
            >  
                Mengupload...  
            </span>  
  
        </button>  
  
    </div>  
  
    <div class="mt-6">  
  
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-900">  
                Daftar Dokumen: <span class="text-emerald-700">{{ $targetUser->id === auth()->id() ? 'Saya' : $targetUser->name }}</span>
            </h2>
            @if ($targetUser->id !== auth()->id())
                <span class="text-xs bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full font-semibold">
                    {{ $uploadedFiles->count() }} Dokumen Terunggah
                </span>
            @endif
        </div>  
  
        <div class="mt-4 space-y-2">  
  
            @forelse ($uploadedFiles as $file)  
  
                <div  
                    wire:key="uploaded-file-{{ $file->id }}"  
                    class="flex justify-between items-center p-2 border rounded bg-white"  
                >  
  
                    <div>  
  
                        <p>  
                            <strong>  
                                {{ $file->jenisFile->name ?? '-' }}  
                            </strong>  
                        </p>  
  
                        <p class="text-sm text-gray-700">  
                            {{ $file->name }}  
                        </p>  
  
                        @if ($file->mulai && $file->selesai)  
  
                            <p class="text-xs text-gray-600">  
                                Berlaku:  
                                {{ $file->mulai }}  
                                s/d  
                                {{ $file->selesai }}  
                            </p>  
  
                        @endif  
  
                        @if ($file->jumlah_jam)  
  
                            <p class="text-xs text-gray-600">  
                                Jumlah Jam:  
                                {{ $file->jumlah_jam }} jam  
                            </p>  
  
                        @endif  
  
                    </div>  
  
                    <div class="flex gap-2">  
  
                        <button  
                            type="button" 
                            wire:click="downloadFile({{ $file->id }})" 
                            class="text-success-700 hover:underline text-sm" 
                        > 
                            Download 
                        </button> 
 
                        <button  
                            type="button"  
                            onclick="confirmRemove(  
                                'Dokumen ini akan dihapus secara permanen!',  
                                () => {  
                                    Livewire.find('{{ $this->getId() }}').call(  
                                        'deleteFile',  
                                        {{ $file->id }}  
                                    );  
                                }  
                            )"  
                            class="text-red-600 hover:underline text-sm"  
                        >  
                            Hapus  
                        </button>  
  
                    </div>  
  
                </div>  
  
            @empty  
  
                <p class="text-gray-700">  
                    Belum ada dokumen yang diupload.  
                </p>  
  
            @endforelse  
  
        </div>  
  
    </div>  
  
</div>
