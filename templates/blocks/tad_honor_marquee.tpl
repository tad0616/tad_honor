<{if $block.content|default:false}>
  <script type="text/javascript">
    (function () {
      var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduceMotion || !window.jQuery) {
        return;
      }
      //jquery.marquee 外掛使用 jQuery 4 已移除的 $.isFunction，先補相容函式
      if (!$.isFunction) {
        $.isFunction = function (obj) { return typeof obj === 'function'; };
      }
      $(document).ready(function () {
        if ($.fn.marquee2) {
          $("#tad_honor_marquee2").marquee2({yScroll: "bottom"});
        }
      });
    })();
  </script>

  <ul id="tad_honor_marquee2" class="tad-honor-marquee" style="height: <{$block.height|default:1.5}>rem; background-color: <{$block.options2|default:'#f2f2ff'}>; border: <{$block.options3|default:'1px solid #08084d'}>;">
    <{foreach from=$block.content item=data}>
      <li style="font-size: <{$block.options1|default:1}>rem;">
        <img src="<{$xoops_url}>/modules/tad_honor/images/<{cycle values='trophy,cup,medal,certificate,competition,medal2'}>.svg" alt="" aria-hidden="true" class="tad-honor-marquee-icon" loading="lazy">
        <a href="<{$xoops_url}>/modules/tad_honor/index.php?honor_sn=<{$data.honor_sn}>"><{$data.honor_title|escape}></a>
      </li>
    <{/foreach}>
  </ul>
<{/if}>
