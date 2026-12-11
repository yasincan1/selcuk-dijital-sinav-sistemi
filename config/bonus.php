<?php
declare(strict_types=1);
function bonusValue($input):float{
 if(!is_string($input)&&!is_int($input)&&!is_float($input))throw new DomainException('Bonus puanı geçersiz.');$s=str_replace(',','.',trim((string)$input));if(!preg_match('/^(?:\d{1,2}|100)(?:\.\d{1,2})?$/D',$s)||(float)$s>100)throw new DomainException('Bonus 0–100 arasında, en fazla iki ondalık olmalı.');return (float)$s;
}
function bonusTotal(float $base,$bonus):array{
 if(!is_finite($base)||$base<0||$base>100.00001)throw new DomainException('Ham not 0–100 arasında olmalı.');$base=round($base,2);$value=bonusValue($bonus);$total=round(min(100,$base+$value),2);return ['base_score'=>round($base,2),'bonus_points'=>$value,'bonus_applied'=>round($total-$base,2),'score'=>$total];
}
