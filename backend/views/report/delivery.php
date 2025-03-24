<?php

use common\models\search\OrderSearch;
use yii\bootstrap4\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/**
 * @var yii\web\View $this
 * @var string $start_date
 * @var string $end_date
 * @var array $data
 * @var array $orders
 * @var array $clients
 * @var array $clients2group
 * @var array $products
 * @var array $groups
 * @var array $groups_id
 * @var array $sizes
 * @var array $total
 * @var array $pyramid_number
 */

//var_dump($total); die();
//var_dump($sizes);
//var_dump($groups);die();
//var_dump($groups_id);die();
//var_dump($clients2group);die();
//var_dump($data); die();
//var_dump(count($data));
//var_dump($pyramid_number);die();
$rowSpan = 1;
if (count($data) > 1) {
    $rowSpan = 2;
}
$jgroups = [];
foreach ($groups as $group) {
    $jgroups[$group->id]['name'] = $group->name;
    $jgroups[$group->id]['location'] = $group->location;
}
//var_dump($data);die();
//var_dump($clients);die();
//var_dump($pyramid_number);die();
$json = json_encode([
    'start_date' => $start_date,
    'end_date' => $end_date,
    'orders' => $orders,
    'clients' => $clients,
    'clients2group' => $clients2group,
    'products' => $products,
    'groups' => $jgroups,
    'groups_id' => $groups_id,
    'sizes' => $sizes,
    'total' => $total,
    'pyramid_number' => $pyramid_number,
    'data' => $data,
]);
//var_dump($json);die();
?>
<div style="overflow: auto">
    <?php $form = \yii\widgets\ActiveForm::begin(['action' => '/admin/report/delivery-exel', 'method' => 'post']); ?>
    <button id="delivery-export" type="submit" class="button btn-success float-right" style="margin-top: 0px;">Экспорт в Эксель</button>
    <input type="hidden" name="packages" value='<?=$json?>'>
    <?php \yii\widgets\ActiveForm::end(); ?>

<?php
$this->title = 'Отчет по доставке ';
if (count($data) > 1) {
    //echo '<h6 style="margin-left: 75px; margin-bottom: 24px;">период ' . date('d.m.Y', strtotime($start_date)) . '-' . date('d.m.Y', strtotime($end_date)) . '</h6>';
    $this->title .= 'на период ' . date('d.m.Y', strtotime($start_date)) . '-' . date('d.m.Y', strtotime($end_date));
} else {
    $this->title .= 'на ' . date('d.m.Y', strtotime($start_date));
}
?>
<table class="table table-bordered" style="border-bottom: 0px;">
    <thead>
        <tr>
            <th rowspan="<?=$rowSpan?>" style="width: 75px;">№<br>п/п</th>
            <th rowspan="<?=$rowSpan?>">Заказчики</th>
            <?php foreach ($data as $key => $value) {
                $count = 0;
                if ($rowSpan == 1) { ?>
                    <th>СП</th>
                    <th>Количество</th>
                    <th>№ заказа</th>
                    <th>№ пирамиды</th>
                    <th>№ рейса</th>
                    <th>Примечания</th>
                <?php } else {
                    echo '<th colspan="6">'.date('d.m.Y', strtotime($key)).'</th>';
                } ?>
            <?php }
                if ($rowSpan == 2) {
                    echo '</tr><tr>';
                    foreach ($data as $key => $value) { ?>
                        <th>СП</th>
                        <th>Количество</th>
                        <th>№ заказа</th>
                        <th>№ пирамиды</th>
                        <th>№ рейса</th>
                        <th>Примечания</th>
                    <?php
                    }
                    //echo '</tr>';
                }
            ?>
        </tr>
    </thead>
    <tbody>
        <?php
        //foreach ($data as $date_id => $datagroups) {
            //var_dump($datagroups);die();
            foreach ($clients2group as $group_id => $dataclients) {
                //var_dump($dataclients);die();
        ?>
            <tr>
                <td colspan="8" align="center"><b><?=$groups[$group_id]['name']?>, <?=$groups[$group_id]['location']?></b></td>
            </tr>
            <?php
                //var_dump($dataclients);die();
                $num = 1;
                foreach ($dataclients as $client_id) {
                    echo '<tr>';
                    //foreach ($data as $date_id => $datagroups) {
                        $count = 0;
                        foreach ($sizes as $ksize => $size) {
                            if ($count) echo '</tr><tr>';
                            //var_dump(implode(', ', @$client['orders'][$size]));
                            //var_dump(empty(@$client['orders'][$size]) ? '' : implode(', ', @$client['orders'][$size]));//die();
                            foreach ($data as $date_id => $datagroups) {
                                $client = @$data[$date_id][$group_id][$client_id];
                                //var_dump(@$client['orders']);die();
                                if ($count == 0) {
                                    echo '<td rowspan="' . count($sizes) . '" style="min-width: 55px;">' . $num . '</td>';
                                    echo '<td rowspan="' . count($sizes) . '">' . $clients[$client_id] . '</td>';
                                }

                                echo '<td>' . $size . '</td>';
                                echo '<td>' . @$client['count'][$size] . '</td>';
                                $out = empty(@$client['orders'][$size]) ? '' : implode(', ', array_unique(@$client['orders'][$size]));
                                //var_dump($out);
                                echo '<td>' . $out . '</td>';

                                $out = empty(@$client['pyramids'][$size]) ? '' : implode(', ', array_unique(@$client['pyramids'][$size]));
                                echo '<td>' . $out . '</td>';

                                $out = empty(@$client['reice'][$size]) ? '' : implode(', ', array_unique(@$client['reice'][$size]));
                                echo '<td>' . $out . '</td>';

                                $out = empty(@$client['comments'][$size]) ? '' : implode(', ', array_unique(@$client['comments'][$size]));
                                echo '<td>' . $out . '</td>';

                                //if ($count) echo '</tr>';

                                //if ($ksize < ($count - 1)) echo '</tr>';

                                $count++;
                            }
                        }
                    $num++;
                    //}
                    echo '</tr>';
                }
            ?>
            <tr>
                <?php
                $fisrts_col = true;
                foreach ($sizes as $sz) {
                    if ($fisrts_col) {
                        ?>
                        <td rowspan="<?=count($sizes)?>"></td>
                        <td rowspan="<?=count($sizes)?>">ИТОГО</td>
                        <?php
                        $fisrts_col = false;
                    }
                    foreach ($total as $date_id => $value) {
                        $count = 0;
                        foreach ($sizes as $size) {
                            if ($size != $sz) continue;
                            if (isset($total[$date_id]['groups'][$group_id][$size])) $itog = $total[$date_id]['groups'][$group_id][$size];
                            else $itog = 0;

                            //if ($count) echo '</tr><tr>';
                            echo '<td>' . $size . '</td>';
                            echo '<td>' . $itog . '</td>';
                            echo '<td></td>';
                            echo '<td></td>';
                            echo '<td></td>';
                            echo '<td></td>';

                            $count++;
                        }
                    }
                    echo '</tr><tr>';
                }
                ?>
            </tr>
        <?php
            }
        //}
        ?>
        <tr>
            <?php
            $fisrts_col = true;
            foreach ($sizes as $sz) {
                if ($fisrts_col) {
                    ?>
                    <td rowspan="<?=count($sizes)?>"></td>
                    <td rowspan="<?=count($sizes)?>">ВСЕГО</td>
                    <?php
                    $fisrts_col = false;
                }
                foreach ($total as $date_id => $value) {
                    $count = 0;
                    foreach ($sizes as $size) {
                        if ($size != $sz) continue;
                        if (isset($total[$date_id]['itogo'][$size])) $itog = $total[$date_id]['itogo'][$size];
                        else $itog = 0;

                        //if ($count) echo '</tr><tr>';
                        echo '<td>' . $size . '</td>';
                        echo '<td>' . $itog . '</td>';
                        echo '<td></td>';
                        echo '<td></td>';
                        echo '<td></td>';
                        echo '<td></td>';

                        $count++;
                    }
                }
                echo '</tr><tr>';
            }
            ?>
        </tr>
        <tr>
            <td colspan="<?= (2 + count($data) * 6) ?>" style="border: 0px;">Примечание</td>
        </tr>
        <tr>
            <?php
            $count = 0;
            $index = 0;
            foreach ($data as $date_id => $datagroups) {
                echo '<td colspan="'.($count ? 6 : 8).'" style="border: none; padding: 0px;">';
            ?>
                <table class="table table-bordered" style="width: auto; margin-bottom: 0px;">
                    <tr>
                        <?php
                        if (!$index) {
                            echo '<td style="width: 76px; min-width: 76px;"></td>';
                            echo '<td></td>';
                        }
                        ?>
                        <td><b>глубина сп</b></td>
                        <td><b>ширина сп</b></td>
                        <td><b>количество в стопке</b></td>
                        <td><b>примечание</b></td>
                    </tr>
                    <?php
                    foreach ($pyramid_number as $day => $items) {
                        foreach ($items as $number) {
                            //if (@$number[array_key_first($number)]['date'] != $date_id) continue;
                            $count = 0;
                            echo '<tr>';
                            foreach ($sizes as $size) {
                                $name = null;
                                $pnum = null;
                                if (!@$number[$size]['name']) {
                                    foreach ($sizes as $sizex) {
                                        if (@$number[$sizex]['name']) {
                                            $name = $number[$sizex]['name'];
                                            $pnum = $number[$sizex]['number'];
                                            break;
                                        }
                                    }
                                } else {
                                    $name = $number[$size]['name'];
                                    $pnum = $number[$size]['number'];
                                }

                                if ($count) echo '</tr><tr>';

                                if (!$count && !$index) echo '<td style="width: 76px; min-width: 76px;" rowspan="'.count($sizes).'">'.$pnum.'</td>';
                                if (!$count && !$index) echo '<td rowspan="'.count($sizes).'">' . $name . '</td>';
                                echo '<td>' . $size . '</td>';
                                //echo '<td>' . $number[$size]['height'] . '</td>';
                                echo '<td>' . (@$number[array_key_first($number)]['date'] != $date_id ? '' : @$number[$size]['width']) . '</td>';
                                echo '<td>' . (@$number[array_key_first($number)]['date'] != $date_id ? '' : @$number[$size]['count']) . '</td>';
                                echo '<td>' . (@$number[array_key_first($number)]['date'] != $date_id ? '' : @$number[$size]['remark']) . '</td>';


                                $count++;
                            }
                            echo '</tr>';
                        }
                    }
                    ?>
                </table>

                <?php
                echo '</td>';
                $count++;
                $index++;
            }
            ?>
        </tr>
    </tbody>
</table>

    <p>Если пакеты высотой более 2000мм то ставим на отдельныю пирамиду длиной от 2300мм</p>

</div>
