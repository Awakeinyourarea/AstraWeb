<?php

/**
* @fileoverview monster.php, display a monster
* @author Vincent Thibault (alias KeyWorld - Twitter: @robrowser)
* @version 1.0.0
*/


// Avoid direct access
defined("__ROOT__") OR die();


// Include Render class
require_once(  __ROOT__ . 'render/class.MonsterRender.php' );
require_once(  __ROOT__ . 'core/class.Apng.php' );



class Monster_Controller extends Controller {

	/**
	 * Load database, specify where to cache things
	 */
	public function __construct()
	{
		Cache::setNamespace('monster');
	}


	/**
	 * Process entry
	 */
	public function process($mobid)
	{
		header('Content-type:image/png');
		header('Cache-Control: max-age='. Cache::$time .', public');

		Cache::setFilename($mobid . ".png");
		$content    = "";

		// Load the cache file ?
		if( Cache::get($content) ) {
			die( $content );
		}

		// Render and cache
		$this->render($mobid);
		Cache::save();
	}


	/**
	 * Render avatar
	 */
	private function render($mobid)
	{
		// What you want
		$gen                 = new MonsterRender();
		$gen->action         = MonsterRender::ACTION_IDLE;
		$gen->direction      = MonsterRender::DIRECTION_SOUTHEAST;
		$gen->class          = $mobid;

		$gdFrames = array();
		$minX = 9999; $minY = 9999; $maxX = -1; $maxY = -1;
		for ($i = 0; $i < 8; $i++) {
			$gen->body_animation = $i;
			$img = $gen->render();
			$w = imagesx($img); $h = imagesy($img);
			for ($y = 0; $y < $h; $y++) {
				for ($x = 0; $x < $w; $x++) {
					$a = (imagecolorat($img, $x, $y) >> 24) & 0x7F;
					if ($a < 120) {
						if ($x < $minX) $minX = $x;
						if ($x > $maxX) $maxX = $x;
						if ($y < $minY) $minY = $y;
						if ($y > $maxY) $maxY = $y;
					}
				}
			}
			$gdFrames[] = $img;
		}

		$frames = array();
		$useCrop = ($maxX >= $minX && $maxY >= $minY);
		if ($useCrop) {
			$pad = 4;
			$w0 = imagesx($gdFrames[0]); $h0 = imagesy($gdFrames[0]);
			$minX = max(0, $minX - $pad);
			$minY = max(0, $minY - $pad);
			$maxX = min($w0 - 1, $maxX + $pad);
			$maxY = min($h0 - 1, $maxY + $pad);
			$cw = $maxX - $minX + 1;
			$ch = $maxY - $minY + 1;
		}

		foreach ($gdFrames as $img) {
			if ($useCrop) {
				$cropped = imagecreatetruecolor($cw, $ch);
				imagealphablending($cropped, false);
				imagesavealpha($cropped, true);
				$tr = imagecolorallocatealpha($cropped, 0, 0, 0, 127);
				imagefilledrectangle($cropped, 0, 0, $cw, $ch, $tr);
				imagecopy($cropped, $img, 0, 0, $minX, $minY, $cw, $ch);
				imagedestroy($img);
				$img = $cropped;
			}
			ob_start();
			imagepng($img);
			$frames[] = ob_get_clean();
			imagedestroy($img);
		}

		echo ApngEncoder::encode($frames, 140);
	}

}
