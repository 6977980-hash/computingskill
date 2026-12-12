<?php
/**
 * P3 (12 Dec 2026 recovery plan, S2/R2): the eight calculators that ranked
 * on Google before the November 2026 core update and rank on Bing now get
 * a "Formula, sources and worked example" box under "How This Calculator
 * Works": the formula in plain words, worked examples computed from the
 * same numbers the tool uses, and named sources with links.
 *
 * "From Ali's own PC" blocks are printed only from cs_p3_own_pc_data(),
 * which holds Ali's own readings. Nothing there is filled in until he has
 * sent the reading: no "tested" or "measured" claim without his data.
 *
 * Also here: the GPU idle figure shared with calculators.js
 * gpuIdleWatts() (5W + 5% of board power, P3 calibration).
 *
 * @package ComputingSkill
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GPU idle watts: 5W + 5% of board power. Mirror of gpuIdleWatts() in
 * assets/js/calculators.js. Reviews: GamersNexus RTX 5090 FE 46W, RTX 4090
 * 28-29W; TechPowerUp RTX 5090 about 30W (15% of board power would be 86W
 * and 68W).
 */
function cs_p3_gpu_idle( $g ) {
	return (int) round( 5 + (float) $g['tdp_w'] * 0.05 );
}

/** The eight pages. */
function cs_p3_pages() {
	return array(
		'storage-calculator',
		'resolution-calculator',
		'gpu-power-consumption-calculator',
		'cpu-power-consumption-calculator',
		'ssd-tbw-calculator',
		'ssd-lifespan-calculator',
		'upload-time-calculator',
		'pc-compatibility-checker',
	);
}

/** "1 h 2 min 3 s" style duration. */
function cs_p3_time( $s ) {
	$s = (int) round( $s );
	$h = intdiv( $s, 3600 );
	$m = intdiv( $s % 3600, 60 );
	$r = $s % 60;
	$out = array();
	if ( $h ) {
		$out[] = $h . ' h';
	}
	if ( $m ) {
		$out[] = $m . ' min';
	}
	if ( $r && $h < 1 ) {
		$out[] = $r . ' s';
	}
	return $out ? implode( ' ', $out ) : '0 s';
}

function cs_p3_link( $label, $url ) {
	return '<a href="' . esc_url( $url ) . '" rel="noopener" target="_blank">' . esc_html( $label ) . '</a>';
}

/**
 * Ali's own readings. Keys = page slug. Each entry:
 *   'title' => heading text, 'rows' => [ [ what, his reading, tool estimate ] ],
 *   'note'  => one or two sentences, 'date' => 'YYYY-MM-DD' of the reading.
 * Only Ali's own numbers go here.
 */
function cs_p3_own_pc_data() {
	return array();
}

/**
 * Box content per page: 'formula' (plain words), 'examples' (list items,
 * escaped HTML), 'sources' (list of [ label, url ]).
 */
function cs_p3_box( $slug ) {
	$n = 'cs_aeo_num';
	switch ( $slug ) {
		case 'storage-calculator':
			$need  = 2500 * 25 / 1000;
			$left  = 1000 - 700 - $need;
			$gib   = 1e12 / pow( 1024, 3 );
			$video = 2 * 60 * 170 / 1000;
			return array(
				'formula'  => __( 'Space needed (GB) = average file size (MB) × number of files ÷ 1,000. Space left = drive capacity − space already used − space needed. Sizes are decimal (1GB = 1,000MB), the way drive makers label drives.', 'computingskill' ),
				'examples' => array(
					esc_html( sprintf(
						/* translators: 1: GB needed, 2: GB left */
						__( '2,500 RAW photos at 25MB each need %1$sGB. On a 1TB drive with 700GB already used, %2$sGB is left afterwards.', 'computingskill' ),
						$n( $need, 1 ),
						$n( $left, 1 )
					) ),
					esc_html( sprintf(
						/* translators: %s: GB */
						__( 'Two hours of 4K iPhone video at 30 fps (about 170MB a minute in HEVC) is 120 minutes × 170MB = %sGB, so enter 170 as the file size and 120 as the number of files.', 'computingskill' ),
						$n( $video, 1 )
					) ),
					esc_html( sprintf(
						/* translators: %s: GiB */
						__( 'Why a new 1TB drive shows less in Windows: 1,000,000,000,000 bytes ÷ 1,073,741,824 bytes per Windows “GB” = %s, so Windows lists it as about 931GB. Nothing is missing.', 'computingskill' ),
						$n( $gib, 1 )
					) ),
				),
				'sources'  => array(
					array( __( 'Seagate: why a drive reports less capacity than its label', 'computingskill' ), 'https://www.seagate.com/support/kb/why-does-my-hard-drive-report-less-capacity-than-indicated-on-the-drives-label-172191en/' ),
					array( __( 'NIST: decimal and binary prefixes', 'computingskill' ), 'https://physics.nist.gov/cuu/Units/binary.html' ),
					array( __( 'Apple’s published iPhone video sizes (about 170MB a minute for 4K 30 fps HEVC)', 'computingskill' ), '' ),
				),
			);

		case 'resolution-calculator':
			$uw = 3440 * 1440;
			return array(
				'formula'  => __( 'Total pixels = width × height; megapixels = total pixels ÷ 1,000,000. The aspect ratio is width and height divided by their greatest common divisor, and the nearest common ratio (16:9, 21:9 and so on) is named when it is within 3%.', 'computingskill' ),
				'examples' => array(
					esc_html( sprintf(
						/* translators: 1: pixels, 2: MP */
						__( 'An ultrawide 3440 × 1440 monitor has %1$s pixels (%2$s MP). Both sides divide by 80, giving an exact ratio of 43:18, which is within 3%% of 21:9, the ratio it is sold as.', 'computingskill' ),
						$n( $uw ),
						$n( $uw / 1e6, 2 )
					) ),
					esc_html( sprintf(
						/* translators: 1: 4K pixels, 2: 1080p pixels */
						__( '4K UHD (3840 × 2160) has %1$s pixels and 1080p (1920 × 1080) has %2$s: exactly four times as many, which is why a game where the graphics card is the limit at 120 FPS in 1080p usually drops to around 50 FPS at 4K (the drop is less than 4× because some of each frame’s work doesn’t grow with pixels).', 'computingskill' ),
						$n( 3840 * 2160 ),
						$n( 1920 * 1080 )
					) ),
				),
				'sources'  => array(
					array( __( 'ITU-R BT.709 (1920 × 1080 HDTV)', 'computingskill' ), 'https://www.itu.int/rec/R-REC-BT.709' ),
					array( __( 'ITU-R BT.2020 (3840 × 2160 and 7680 × 4320 UHDTV)', 'computingskill' ), 'https://www.itu.int/rec/R-REC-BT.2020' ),
				),
			);

		case 'gpu-power-consumption-calculator':
			$gpus = function_exists( 'cs_get_gpu_data' ) ? cs_get_gpu_data() : array();
			$ex   = array();
			if ( isset( $gpus['rtx-4070'] ) ) {
				$g     = $gpus['rtx-4070'];
				$game  = round( $g['tdp_w'] * 0.9 );
				$kwh   = $game * 3 * 30 / 1000;
				$ex[]  = esc_html( sprintf(
					/* translators: 1: TBP, 2: idle, 3: gaming, 4: kWh, 5: cost */
					__( 'RTX 4070 (%1$dW board power): about %2$dW idle (5W + 5%%), %3$dW gaming (90%%) and %1$dW at full load. Three hours of gaming a day for 30 days is %3$dW × 90 h = %4$s kWh, about $%5$s at $0.15 per kWh.', 'computingskill' ),
					(int) $g['tdp_w'],
					cs_p3_gpu_idle( $g ),
					$game,
					$n( $kwh, 1 ),
					$n( $kwh * 0.15, 2 )
				) );
			}
			if ( isset( $gpus['rtx-4090'], $gpus['rtx-5090'] ) ) {
				$a    = $gpus['rtx-4090'];
				$b    = $gpus['rtx-5090'];
				$ex[] = esc_html( sprintf(
					/* translators: 1: 4090 gaming, 2: 5090 gaming, 3: 4090 idle, 4: 5090 idle */
					__( 'How close the estimate is: the calculator puts the RTX 4090 at %1$dW and the RTX 5090 at %2$dW while gaming; overclocking.com measured 417W and 559W in Cyberpunk 2077 at 4K ultra, so the heaviest games run a little above 90%%. At idle the calculator says %3$dW and %4$dW; GamersNexus measured 28–29W and 46W on the desktop.', 'computingskill' ),
					(int) round( $a['tdp_w'] * 0.9 ),
					(int) round( $b['tdp_w'] * 0.9 ),
					cs_p3_gpu_idle( $a ),
					cs_p3_gpu_idle( $b )
				) );
			}
			return array(
				'formula'  => __( 'Idle ≈ 5W + 5% of the card’s rated board power (TBP). Gaming ≈ 90% of board power. Full load = board power. Monthly energy (kWh) = watts × hours ÷ 1,000; cost = kWh × your price per kWh.', 'computingskill' ),
				'examples' => $ex,
				'sources'  => array(
					array( __( 'NVIDIA RTX 4070 family specs (board power, recommended PSU)', 'computingskill' ), 'https://www.nvidia.com/en-us/geforce/graphics-cards/40-series/rtx-4070-family/' ),
					array( __( 'GamersNexus RTX 5090 FE review (idle and gaming power)', 'computingskill' ), 'https://gamersnexus.net/gpus/nvidia-geforce-rtx-5090-founders-edition-review-benchmarks-gaming-thermals-power' ),
					array( __( 'overclocking.com RTX 5090 FE review, power page', 'computingskill' ), 'https://en.overclocking.com/review-nvidia-rtx-5090-founders-edition/12/' ),
				),
			);

		case 'cpu-power-consumption-calculator':
			$cpus = function_exists( 'cs_get_cpu_data' ) ? cs_get_cpu_data() : array();
			$ex   = array();
			foreach ( array( 'ryzen-5-7600', 'core-i5-13600k', 'ryzen-7-7800x3d' ) as $k ) {
				if ( ! isset( $cpus[ $k ] ) || ! function_exists( 'cs_aeo_cpu_power' ) ) {
					continue;
				}
				$c    = $cpus[ $k ];
				$p    = cs_aeo_cpu_power( $c );
				$x3d  = false !== strpos( $c['name'], 'X3D' );
				$ex[] = esc_html( sprintf(
					/* translators: 1: CPU, 2: TDP, 3: idle, 4: gaming, 5: share, 6: max */
					__( '%1$s (%2$dW TDP, %6$dW maximum power): about %3$dW idle, %4$dW gaming (%5$d%% of %6$dW) and %6$dW at full load.', 'computingskill' ),
					cs_aeo_short( $c ),
					(int) $c['tdp_w'],
					(int) round( $c['tdp_w'] * 0.15 ),
					(int) round( $p['gaming'] ),
					$x3d ? 45 : 55,
					(int) $p['max']
				) );
			}
			$ex[] = esc_html__( 'Electricity: a CPU averaging 48W for 3 hours a day uses 48W × 90 h = 4.3 kWh a month, about $0.65 at $0.15 per kWh.', 'computingskill' );
			return array(
				'formula'  => __( 'Idle ≈ 15% of the rated TDP. Gaming ≈ 55% of the maker’s maximum turbo/boost power (Intel “Maximum Turbo Power”, AMD package power limit, PPT), 45% for AMD X3D chips. Full load = that maximum power, because most boards let a CPU hold it in long all-core work.', 'computingskill' ),
				'examples' => $ex,
				'sources'  => array(
					array( __( 'Intel Core i5-13600K specifications (Processor Base Power 125W, Maximum Turbo Power 181W)', 'computingskill' ), 'https://www.intel.com/content/www/us/en/products/sku/230493/intel-core-i513600k-processor-24m-cache-up-to-5-10-ghz/specifications.html' ),
					array( __( 'AMD’s socket power limit (PPT 88W for 65W-TDP Ryzen, 162W for 120W-TDP)', 'computingskill' ), '' ),
				),
			);

		case 'ssd-tbw-calculator':
			$dwpd = 600 * 1000 / ( 1000 * 365 * 5 );
			$qlc  = 220 * 1000 / ( 1000 * 365 * 5 );
			return array(
				'formula'  => __( 'DWPD = TBW × 1,000 ÷ (capacity in GB × 365 × warranty years). TBW = DWPD × capacity in GB × 365 × years ÷ 1,000. GB a day the warranty covers = TBW × 1,000 ÷ (365 × years).', 'computingskill' ),
				'examples' => array(
					esc_html( sprintf(
						/* translators: 1: DWPD, 2: GB/day */
						__( 'Samsung 870 EVO 1TB: 600 TBW over a 5-year warranty = 600,000 ÷ (1,000 × 1,825) = %1$s DWPD, or about %2$sGB of writes every day for five years.', 'computingskill' ),
						$n( $dwpd, 2 ),
						$n( 600000 / 1825 )
					) ),
					esc_html( sprintf(
						/* translators: 1: DWPD, 2: GB/day */
						__( 'Crucial P3 Plus 1TB (QLC): 220 TBW over 5 years = %1$s DWPD, about %2$sGB a day. Still several times what a home PC writes.', 'computingskill' ),
						$n( $qlc, 2 ),
						$n( 220000 / 1825 )
					) ),
				),
				'sources'  => array(
					array( __( 'Kingston: Ask a Server SSD Expert, TBW and DWPD', 'computingskill' ), 'https://www.kingston.com/us/ssd/dwpd' ),
					array( __( 'Samsung 870 EVO product page (TBW by capacity)', 'computingskill' ), 'https://semiconductor.samsung.com/consumer-storage/internal-ssd/870evo/' ),
					array( __( 'Crucial P3 Plus product page (TBW by capacity)', 'computingskill' ), 'https://www.crucial.com/ssd/p3-plus/ct1000p3pssd8' ),
				),
			);

		case 'ssd-lifespan-calculator':
			return array(
				'formula'  => __( 'Years to reach the TBW rating = TBW × 1,000 ÷ (GB written per day × 365). Your own GB a day = “Total Host Writes” in CrystalDiskInfo ÷ the drive’s age in days (or Power On Hours ÷ 24 for a PC that runs all day).', 'computingskill' ),
				'examples' => array(
					esc_html( sprintf(
						/* translators: 1: years at 20GB, 2: years at 50GB */
						__( 'A 1TB drive rated 600 TBW lasts %1$s years of rated writes at 20GB a day and %2$s years at a heavy 50GB a day.', 'computingskill' ),
						$n( 600000 / ( 20 * 365 ), 1 ),
						$n( 600000 / ( 50 * 365 ), 1 )
					) ),
					esc_html( sprintf(
						/* translators: 1: GB/day, 2: years */
						__( 'Reading your own drive: CrystalDiskInfo shows 12,000GB Total Host Writes on a drive bought 3 years ago. 12,000 ÷ 1,095 days = %1$sGB a day, so a 600 TBW rating covers about %2$s years at that pace.', 'computingskill' ),
						$n( 12000 / 1095, 1 ),
						$n( 600000 / ( 12000 / 1095 * 365 ) )
					) ),
				),
				'sources'  => array(
					array( __( 'Kingston: TBW and DWPD explained', 'computingskill' ), 'https://www.kingston.com/us/ssd/dwpd' ),
					array( __( 'CrystalDiskInfo (free SMART reader, shows Total Host Writes)', 'computingskill' ), 'https://crystalmark.info/en/software/crystaldiskinfo/' ),
					array( __( 'Samsung 870 EVO product page (TBW warranty by capacity)', 'computingskill' ), 'https://semiconductor.samsung.com/consumer-storage/internal-ssd/870evo/' ),
				),
			);

		case 'upload-time-calculator':
			$one = 1000 / ( 10 / 8 );
			$big = 80000 / ( 10 / 8 );
			return array(
				'formula'  => __( 'Time = file size in MB ÷ upload speed in MB/s, where MB/s = Mbps ÷ 8 and 1GB = 1,000MB. The result shows a realistic range at 80–90% of your speed (Wi-Fi, protocol overhead and server load) next to the best case at full speed.', 'computingskill' ),
				'examples' => array(
					esc_html( sprintf(
						/* translators: 1: best, 2: low, 3: high */
						__( '1GB at 10 Mbps: 10 ÷ 8 = 1.25MB/s, and 1,000MB ÷ 1.25 = %1$s at full speed; realistically %2$s to %3$s.', 'computingskill' ),
						cs_p3_time( $one ),
						cs_p3_time( $one / 0.9 ),
						cs_p3_time( $one / 0.8 )
					) ),
					esc_html( sprintf(
						/* translators: 1: best, 2: low, 3: high */
						__( 'An 80GB backup at 10 Mbps: 80,000MB ÷ 1.25MB/s = %1$s at best, %2$s to %3$s in practice. On a 100 Mbps upload the same backup takes under 2 hours.', 'computingskill' ),
						cs_p3_time( $big ),
						cs_p3_time( $big / 0.9 ),
						cs_p3_time( $big / 0.8 )
					) ),
				),
				'sources'  => array(
					array( __( 'Speedtest by Ookla (measure your real upload speed)', 'computingskill' ), 'https://www.speedtest.net/' ),
					array( __( 'FCC Broadband Speed Guide', 'computingskill' ), 'https://www.fcc.gov/consumers/guides/broadband-speed-guide' ),
					array( __( 'NIST: SI prefixes (mega = 1,000,000)', 'computingskill' ), 'https://physics.nist.gov/cuu/Units/binary.html' ),
				),
			);

		case 'pc-compatibility-checker':
			$cpus = function_exists( 'cs_get_cpu_data' ) ? cs_get_cpu_data() : array();
			$gpus = function_exists( 'cs_get_gpu_data' ) ? cs_get_gpu_data() : array();
			$ex   = array();
			if ( isset( $cpus['ryzen-5-7600'], $gpus['rtx-4070-super'] ) ) {
				$c    = $cpus['ryzen-5-7600'];
				$g    = $gpus['rtx-4070-super'];
				$cmax = ! empty( $c['max_power_w'] ) ? (int) $c['max_power_w'] : (int) $c['tdp_w'];
				$load = $cmax + (int) $g['tdp_w'] + 81;
				$tal  = (int) ( ceil( $load * 1.3 / 50 ) * 50 );
				$ven  = ! empty( $g['recommended_psu_w'] ) ? (int) $g['recommended_psu_w'] : 0;
				$ex[] = esc_html( sprintf(
					/* translators: 1: CPU max, 2: GPU TBP, 3: load, 4: with headroom, 5: NVIDIA PSU, 6: final */
					__( 'Ryzen 5 7600 + B650 board + DDR5 + RTX 4070 Super: AM5 matches AM5, DDR5 matches the board, and a 600-series board needs no BIOS update for a Ryzen 7000 chip. Power: %1$dW CPU maximum + %2$dW GPU + 81W for RAM, drives, fans and board = %3$dW; + 30%% headroom, rounded up to 50W = %4$dW; NVIDIA asks for %5$dW for this card, so the checker recommends %6$dW.', 'computingskill' ),
					$cmax,
					(int) $g['tdp_w'],
					$load,
					$tal,
					$ven,
					max( $tal, $ven )
				) );
			}
			$ex[] = esc_html__( 'Same build with a DDR4 kit: it fails, because AM5 boards take DDR5 only. With a Ryzen 5 5600 on a B450 board instead, the socket matches (AM4) but the checker asks for a BIOS update first, as AMD lists for 400-series boards.', 'computingskill' );
			return array(
				'formula'  => __( 'Each check is a published platform rule: CPU socket = board socket; RAM type the socket takes (AM5 and LGA 1851 DDR5 only, AM4 DDR4 only, LGA 1700 either, one type per board); BIOS needs from AMD’s and Intel’s support lists; board size, cooler height and GPU length against the case; PSU ≥ (CPU maximum power + GPU board power + rest of the system) × 1.3, rounded up to 50W, and never below the GPU maker’s figure.', 'computingskill' ),
				'examples' => $ex,
				'sources'  => array(
					array( __( 'AMD: AM5 platform (DDR5, chipsets)', 'computingskill' ), 'https://www.amd.com/en/products/processors/chipsets/am5.html' ),
					array( __( 'NVIDIA RTX 4070 family specs (650W recommended PSU for the 4070 Super)', 'computingskill' ), 'https://www.nvidia.com/en-us/geforce/graphics-cards/40-series/rtx-4070-family/' ),
					array( __( 'LGA 1700 (DDR4 and DDR5 boards)', 'computingskill' ), 'https://en.wikipedia.org/wiki/LGA_1700' ),
				),
			);
	}
	return array();
}

/** The box HTML. */
function cs_p3_box_html( $slug ) {
	$b = cs_p3_box( $slug );
	if ( ! $b ) {
		return '';
	}
	$html  = '<div class="cs-k1-section cs-p3-method">';
	$html .= '<h3>' . esc_html__( 'Formula, sources and worked examples', 'computingskill' ) . '</h3>';
	$html .= '<p><strong>' . esc_html__( 'Formula:', 'computingskill' ) . '</strong> ' . esc_html( $b['formula'] ) . '</p>';
	if ( ! empty( $b['examples'] ) ) {
		$html .= '<p><strong>' . esc_html__( 'Worked examples', 'computingskill' ) . '</strong></p><ul>';
		foreach ( $b['examples'] as $li ) {
			$html .= '<li>' . $li . '</li>';
		}
		$html .= '</ul>';
	}
	if ( ! empty( $b['sources'] ) ) {
		$src = array();
		foreach ( $b['sources'] as $s ) {
			$src[] = $s[1] ? cs_p3_link( $s[0], $s[1] ) : esc_html( $s[0] );
		}
		$html .= '<p class="cs-calc-sources"><strong>' . esc_html__( 'Sources:', 'computingskill' ) . '</strong> ' . implode( '; ', $src ) . '.</p>';
	}
	return $html . '</div>';
}

/** "From Ali's own PC" HTML, empty until his reading is in cs_p3_own_pc_data(). */
function cs_p3_own_pc_html( $slug ) {
	$all = cs_p3_own_pc_data();
	if ( empty( $all[ $slug ] ) ) {
		return '';
	}
	$d     = $all[ $slug ];
	$html  = '<div class="cs-k1-section cs-p3-own">';
	$html .= '<h2>' . esc_html( $d['title'] ) . '</h2>';
	if ( ! empty( $d['rows'] ) ) {
		$html .= '<div class="cs-table-wrap"><table class="cs-hardware-table cs-ref-table cs-k1-table"><caption>' . esc_html( sprintf(
			/* translators: %s: date */
			__( 'Readings from the author’s own PC, %s', 'computingskill' ),
			mysql2date( get_option( 'date_format' ), $d['date'] )
		) ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'What', 'computingskill' ) . '</th><th scope="col">' . esc_html__( 'Ali’s reading', 'computingskill' ) . '</th><th scope="col">' . esc_html__( 'This calculator', 'computingskill' ) . '</th></tr></thead><tbody>';
		foreach ( $d['rows'] as $r ) {
			$html .= '<tr><th scope="row">' . esc_html( $r[0] ) . '</th><td>' . esc_html( $r[1] ) . '</td><td>' . esc_html( $r[2] ) . '</td></tr>';
		}
		$html .= '</tbody></table></div>';
	}
	if ( ! empty( $d['note'] ) ) {
		$html .= '<p>' . wp_kses_post( $d['note'] ) . '</p>';
	}
	return $html . '</div>';
}

/**
 * Box before "Important Limitations" (the end of "How This Calculator
 * Works"); Ali's block before "Related Calculators". Priority 21, after K1.
 */
function cs_p3_page_sections( $content ) {
	if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() || false !== strpos( $content, 'cs-p3-method' ) ) {
		return $content;
	}
	$slug = (string) get_post_field( 'post_name' );
	if ( ! in_array( $slug, cs_p3_pages(), true ) ) {
		return $content;
	}
	$box = cs_p3_box_html( $slug );
	if ( $box ) {
		if ( preg_match( '#<h2[^>]*>\s*Important Limitations#', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			$content = substr_replace( $content, $box, $m[0][1], 0 );
		} elseif ( preg_match( '#<h2[^>]*>\s*(Related Calculators|Frequently Asked)#', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			$content = substr_replace( $content, $box, $m[0][1], 0 );
		} else {
			$content .= $box;
		}
	}
	$own = cs_p3_own_pc_html( $slug );
	if ( $own ) {
		if ( preg_match( '#<h2[^>]*>\s*(Related Calculators|Frequently Asked)#', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			$content = substr_replace( $content, $own, $m[0][1], 0 );
		} else {
			$content .= $own;
		}
	}
	return $content;
}
add_filter( 'the_content', 'cs_p3_page_sections', 21 );
