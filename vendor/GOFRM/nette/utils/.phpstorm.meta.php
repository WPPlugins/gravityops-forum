<?php declare(strict_types=1);

namespace GOFRM\PHPSTORM_META;

override(\GOFRM\Nette\Utils\Arrays::get(0), elementType(0));
override(\GOFRM\Nette\Utils\Arrays::getRef(0), elementType(0));
override(\GOFRM\Nette\Utils\Arrays::grep(0), type(0));
override(\GOFRM\Nette\Utils\Arrays::toObject(0), type(1));

expectedArguments(\GOFRM\Nette\Utils\Image::resize(), 2, \GOFRM\Nette\Utils\Image::ShrinkOnly, \GOFRM\Nette\Utils\Image::Stretch, \GOFRM\Nette\Utils\Image::OrSmaller, \GOFRM\Nette\Utils\Image::OrBigger, \GOFRM\Nette\Utils\Image::Cover);
expectedArguments(\GOFRM\Nette\Utils\Image::calculateSize(), 4, \GOFRM\Nette\Utils\Image::ShrinkOnly, \GOFRM\Nette\Utils\Image::Stretch, \GOFRM\Nette\Utils\Image::OrSmaller, \GOFRM\Nette\Utils\Image::OrBigger, \GOFRM\Nette\Utils\Image::Cover);
