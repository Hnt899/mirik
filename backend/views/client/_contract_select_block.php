<div class="dropdown">
    <button onclick="myFunction()" class="dropbtn" type="button">Выберите договор</button>
    <div id="myDropdown" class="dropdown-content">
        <input type="text" placeholder="Поиск.." id="myInput" onkeyup="filterFunction()">
        <?php
        foreach($contracts as $contract):
            ?>
            <a href="#<?=$contract->id;?>" value="<?=$contract->id;?>"><?=!empty($contract->name) ? $contract->name : ('#' . $contract->id);?></a>
        <?php endforeach;?>
    </div>
</div>


<select class="js-select-formula" name="contract_id" id="client-card-contract-id" style="display: none;">
    <option value=""></option>
    <?php
    //$formulas = \yii\helpers\ArrayHelper::map(PriceList::find()->orderBy(['title' => SORT_ASC])->all(), 'id', 'title');
    foreach($contracts as $contract):
        ?>

        <option value="<?=$contract->id;?>"><?=!empty($contract->name) ? $contract->name : ('#' . $contract->id);?></option>

    <?php endforeach;?>
</select>