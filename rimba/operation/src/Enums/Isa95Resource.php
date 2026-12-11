<?php

namespace Rimba\Operation\Enums;

enum Isa95Resource: string
{
    case Equipment = 'eq';
    case Asset = 'asset';
    case Material = 'mat';
    case Operations = 'ops';
    case Quality = 'qual';
    case Personnel = 'pers';
    case Governance = 'gov';
}
