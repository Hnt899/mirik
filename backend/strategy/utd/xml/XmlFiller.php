<?php

namespace backend\strategy\utd\xml;

use backend\entities\OrderInfo;

/** @deprecated Используется класс HtmlToXmlMaker */
abstract class XmlFiller
{
    protected OrderInfo $orderInfo;
    protected \SimpleXMLElement $xml;

    /**
     * @param \SimpleXMLElement $xml
     * @param OrderInfo $orderInfo
     */
    final public function __construct(
        \SimpleXMLElement $xml,
        OrderInfo $orderInfo
    ) {
        $this->xml = $xml;
        $this->orderInfo = $orderInfo;
    }

    abstract public function fill(): void;
}