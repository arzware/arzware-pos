<?php
namespace App\Enums;

enum Language:int{
    /**
     * Where, Id's Indicates
     * 1 = en = English
     * 2 = (was Hindi, removed in Arzware POS)
     * 3 = ar = Arabic
     * */
    case ENGLISH = 1;
    //case HINDI = 2;
    case ARABIC = 3;
}
