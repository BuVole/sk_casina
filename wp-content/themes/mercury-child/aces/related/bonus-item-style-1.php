<?php
/* SK: na deve nová karta bonusu aj v „Ďalšie bonusy“, inak pôvodná šablóna Mercury. */
if (function_exists('sk_bonus_card') && sk_bonus_card()) return;
include get_template_directory() . '/aces/related/bonus-item-style-1.php';
