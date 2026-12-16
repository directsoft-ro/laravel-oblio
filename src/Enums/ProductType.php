<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

enum ProductType: string
{
    case Goods = 'Marfa';
    case RawMaterials = 'Materii prime';
    case Consumables = 'Materiale consumabile';
    case SemiFinished = 'Semifabricate';
    case FinishedProduct = 'Produs finit';
    case ResidualProduct = 'Produs rezidual';
    case AgriculturalProducts = 'Produse agricole';
    case Animals = 'Animale si pasari';
    case Packaging = 'Ambalaje';
    case InventoryItems = 'Obiecte de inventar';
    case Service = 'Serviciu';
}
