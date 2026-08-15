@if(!empty($url))
<span
    x-data="supportUnreadBadge(@json($url))"
    x-show="count > 0"
    x-cloak
    x-text="count > 99 ? '99+' : count"
    class="ml-2 inline-flex min-w-[1.15rem] items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"
></span>
@endif
