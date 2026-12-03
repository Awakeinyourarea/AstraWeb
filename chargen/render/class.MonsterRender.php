<?php

/**
* @fileoverview MonsterRender - Helper to render a monster, homunculus or pets.
* @author Vincent Thibault (alias KeyWorld - Twitter: @robrowser)
* @version 1.4.6
*/


// Avoid direct access
defined("__ROOT__") OR die();


require_once(  __ROOT__ . 'render/class.RORender.php' );


class MonsterRender extends RORender
{
	/**
	 * Monster actions constants
	 */
	const ACTION_IDLE       = 0;
	const ACTION_WALK       = 1;
	const ACTION_ATTACK     = 2;
	const ACTION_HURT       = 3;
	const ACTION_DIE        = 4;
	const ACTION_FUNNY      = 5; // PET/Homunculus action


	/**
	 * Public options
	 */
	protected $param = array(
		"class"     => 0,
		"accessory" => 0 // pets accessory
	);


	/**
	 * Public access
	 */
	public $body_animation = 0;


	/**
	 * Render, return an image
	 */
	public function render()
	{
		// Larger canvas so big MVPs (e.g. Naght Sieger) are never clipped before auto-crop
		$this->image_size    = array(320, 320);
		$this->dot_reference = array(160, 260);

		// Initialised the image
		$img  = $this->createImage();
		$view = $this->param;

		// Draw unit (without shadow so sprites stay clean on light/dark cards)
		$spr = DB::get_entity_path($view['class']);
		$act = ( !empty($view['accessory']) ) ? DB::get_pet_accessory( $view['accessory'] ) : $spr . '.act';

		$this->renderImage( $img, array(
			"spr" => $spr . '.spr',
			"act" => $act
		));

		// Return resulted image
		return $img;
	}
}
