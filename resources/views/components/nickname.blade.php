{{--
    A driver's nickname, wherever it is shown. It stays on one line in the
    space its layout gives it: resources/js/nickname-fit.js scales a long
    one down, and below the smallest size it ends in an ellipsis. The full
    name stays in the text and the title. Suffix: text after the name, such
    as "+2".
--}}
@props(['name', 'as' => 'span', 'suffix' => ''])

<{{ $as }} data-nickname title="{{ $name }}" {{ $attributes }}>{{ $name }}{{ $suffix }}</{{ $as }}>