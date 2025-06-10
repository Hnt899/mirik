<?php

namespace backend\strategy\utd\xml;

use backend\entities\common\OrderProduct;

class OrderXmlFiller extends XmlFiller
{

    public function fill(): void
    {
        foreach ($this->orderInfo->orderProducts->getAll() as $i => $orderProduct) {
            /** @var OrderProduct $orderProduct */
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['НомСтр'] = $i + 1;
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['НаимТов'] = $orderProduct->getExtendedName();
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['ОКЕИ_Тов'] = $orderProduct->measure->code;
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['НаимЕдИзм'] = $orderProduct->measure->name;
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['КолТов'] = $orderProduct->quantity;
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['ЦенаТов'] = $orderProduct->price->unitPrice;
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['СтТовБезНДС'] = $orderProduct->price->basePrice;
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['НалСт'] = $orderProduct->price->tax . '%';
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]['СтТовУчНал'] = $orderProduct->price->totalPrice;
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]->Акциз->БезАкциз = 'без акциза';
            $this->xml->Документ->ТаблСчФакт->СведТов[$i]->СумНал->СумНал = $orderProduct->price->taxCost;
        }
        
        $this->xml->Документ->ТаблСчФакт->ВсегоОпл['СтТовБезНДСВсего'] = $this->orderInfo->price->basePrice;
        $this->xml->Документ->ТаблСчФакт->ВсегоОпл['СтТовУчНалВсего'] = $this->orderInfo->price->totalPrice;
        $this->xml->Документ->ТаблСчФакт->ВсегоОпл->СумНалВсего->СумНал = $this->orderInfo->price->taxCost;
    }
}