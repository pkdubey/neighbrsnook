
    <div class="grid grid-cols-12 gap-6 mt-5 mb-5 relative z-30">
        @foreach($users as $data)
        <div class="intro-y col-span-12 md:col-span-4">
            <div class="box">
                <div class="flex flex-col lg:flex-row items-center p-5">
                    <div class="w-24 h-24 lg:w-12 lg:h-12 image-fit lg:mr-1">
                        <img alt="Profile Pic" class="rounded-full" src="{{ asset('storage/' . $data->userpic) }}">
                    </div>
                    <div class="lg:ml-2 lg:mr-auto text-center lg:text-left mt-3 lg:mt-0">
                        <a href="" class="font-medium">{{ $data->name }}</a>
                        <div class="text-gray-600 text-xs mt-0.5">
                            {{ $data->id }} | {{ $data->neighborhood->name ?? 'N/A' }} | {{ $data->city->name ?? 'N/A' }}
                        </div>
                    </div>
                    <div class="flex mt-4 lg:mt-0">
                        <a href="{{route('members.info.profile', $data->id )}}">
                            <button class="btn btn-outline-secondary py-1 px-2">Profile</button>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach



    </div>
      {{ $users->links() }}
