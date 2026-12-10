{{--
    A string of glowing, swaying C9 bulbs (Christmas-themed events only), the same lights as the
    Christmas lights page. Optional $class: positioning classes for the strip; in normal flow by default.
--}}
@if($isChristmas)
    @include('christmas-lights._string-lights', ['class' => $class ?? 'relative'])
@endif
