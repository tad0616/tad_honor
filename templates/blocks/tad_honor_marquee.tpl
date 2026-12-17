<{if $block.content|default:false}>
  <div id="tad_honor_marquee2" class="tad-honor-marquee" style="height: <{$block.height|default:1.5}>rem; background-color: <{$block.options2|default:'#f2f2ff'}>; color: <{$block.text_color|default:'#1a1a1a'}>; border: <{$block.options3|default:'1px solid #08084d'}>; font-size: <{$block.options1|default:1}>rem;"></div>
  <script type="text/javascript">
    (function () {
      function initTadHonorMarquee() {
        if (typeof TadMarquee === 'undefined') {
          return;
        }
        new TadMarquee('tad_honor_marquee2', {
          direction: '<{$block.direction|default:'up'}>',
          speed: <{$block.speed|default:15}>,
          showPauseButton: <{if $block.button_position|default:'top' == 'none'}>false<{else}>true<{/if}>,
          pauseButtonPosition: '<{$block.button_position|default:'top'}>',
          items: <{$block.items_json}>
        });
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTadHonorMarquee);
      } else {
        initTadHonorMarquee();
      }
    })();
  </script>
<{/if}>
