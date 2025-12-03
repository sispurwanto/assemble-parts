<?php
// src/Packer.php
require_once __DIR__.'/Models.php';

class Box {
  public $x,$y,$z,$w,$h,$d; // pos x,y,z and dims w=panjang, h=lebar, d=tinggi (casein coords)
  public function __construct($x,$y,$z,$w,$h,$d){$this->x=$x;$this->y=$y;$this->z=$z;$this->w=$w;$this->h=$h;$this->d=$d;}
}

class Packer {
  private $steelcases; // array of steelcase objects (instances)
  public function __construct($steelcases) {
    $this->steelcases = $steelcases;
  }

  // utility: return permutations of dims (3 dims) -> 6 orientations
  private function orientations($dim) {
    [$a,$b,$c]=$dim;
    $list = [
      [$a,$b,$c],[$a,$c,$b],[$b,$a,$c],[$b,$c,$a],[$c,$a,$b],[$c,$b,$a]
    ];
    // unique
    $seen=[];$res=[];
    foreach($list as $l){$k=implode('x',$l); if(!isset($seen[$k])){$seen[$k]=1;$res[]=$l;}}
    return $res;
  }

  // main method: $items = [['kode'=>..., 'qty'=>n]]; each item merged into single-unit records first
  // $partsMap preloaded map kode->part_item
  public function pack($items, $partsMap) {
    // expand items into units
    $units=[];
    foreach($items as $it){
      $p = $partsMap[$it['kode']];
      $qty = intval($it['qty']);
      // for methods with snp >1, consider grouping later for carton_box
      for($i=0;$i<$qty;$i++){
        $units[] = [
          'kode'=>$p['kode'],
          'dims'=>[floatval($p['dim_panjang']),floatval($p['dim_lebar']),floatval($p['dim_tinggi'])],
          'berat'=>floatval($p['berat']),
          'metode'=>$p['metode_packing'],
          'snp'=>intval($p['snp'])
        ];
      }
    }

    // sort units by berat desc (heavy -> light)
    usort($units, function($a,$b){ return $b['berat'] <=> $a['berat']; });

    // prepare results container per steelcase instance
    $results = [];
    foreach($this->steelcases as $sc) {
      $box = new Box(0,0,0,floatval($sc['casein_panjang']), floatval($sc['casein_lebar']), floatval($sc['casein_tinggi']));
      $results[$sc['id']] = [
        'steelcase'=>$sc,
        'free'=>[$box],
        'items'=>[],
        'used_volume'=>0.0,
        'used_weight'=>0.0
      ];
    }

    // attempt placing each unit into first steelcase that fits (first-fit)
    foreach($units as $unit){
      $placed = false;
      foreach($results as $scid => &$res){
        // try all free spaces and orientations
        foreach($res['free'] as $findex => $free){
          foreach($this->orientations($unit['dims']) as $ori){
            [$pw,$ph,$pd] = $ori;
            if($pw <= $free->w + 1e-6 && $ph <= $free->h + 1e-6 && $pd <= $free->d + 1e-6){
              // place at free->x,y,z
              $pos = ['x'=>$free->x,'y'=>$free->y,'z'=>$free->z];
              $res['items'][] = [
                'kode'=>$unit['kode'],
                'qty'=>1,
                'pos'=>$pos,
                'dims'=>['w'=>$pw,'h'=>$ph,'d'=>$pd],
                'berat'=>$unit['berat']
              ];
              $res['used_weight'] += $unit['berat'];
              $res['used_volume'] += ($pw*$ph*$pd);

              // split free space (simple guillotine-like split into up to 3)
              $newSpaces = [];
              // space right
              if($free->w - $pw > 1e-6){
                $newSpaces[] = new Box($free->x + $pw, $free->y, $free->z, $free->w - $pw, $free->h, $free->d);
              }
              // space front (y)
              if($free->h - $ph > 1e-6){
                $newSpaces[] = new Box($free->x, $free->y + $ph, $free->z, $pw, $free->h - $ph, $free->d);
              }
              // space above (z)
              if($free->d - $pd > 1e-6){
                $newSpaces[] = new Box($free->x, $free->y, $free->z + $pd, $pw, $ph, $free->d - $pd);
              }

              // remove used free and add new ones
              array_splice($res['free'], $findex, 1);
              foreach($newSpaces as $ns) $res['free'][] = $ns;

              // optionally merge or prune tiny free spaces (not implemented for simplicity)
              $placed = true;
              break 3; // break orientations, free loop, and go to next unit
            }
          }
        }
      }
      if(!$placed){
        // cannot place item into any steelcase -> leave unplaced for now
        // store in an 'unplaced' bucket
        if(!isset($results['__unplaced'])) $results['__unplaced'] = ['items'=>[]];
        $results['__unplaced']['items'][] = $unit;
      }
    } // end for each unit

    return $results;
  } // pack
}
