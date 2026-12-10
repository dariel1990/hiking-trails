{{--
    Snowfall that settles into a drift along the bottom of its container (Christmas-themed events only),
    the same canvas snow as the Christmas lights page. Drop it inside a positioned container.
    Optional $class: stacking classes (e.g. '-z-10' to sit under the hero text).
--}}
@if($isChristmas)
    @include('christmas-lights._snowfall', ['layer' => $class ?? ''])
@endif
