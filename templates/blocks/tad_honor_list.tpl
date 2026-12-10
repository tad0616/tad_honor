<{if $block.content|default:false}>
    <ul class="vertical_menu tad-honor-block-list">
        <{foreach from=$block.content item=data}>
            <li>
                <a href="<{$xoops_url}>/modules/tad_honor/index.php?honor_sn=<{$data.honor_sn}>">
                    <img src="<{$xoops_url}>/modules/tad_honor/images/<{cycle values='trophy,cup,medal,certificate,competition,medal2'}>.svg" alt="" aria-hidden="true" class="tad-honor-block-icon" loading="lazy">
                    <span class="tad-honor-block-text">
                        <span class="tad-honor-block-date"><{$data.honor_date|escape}></span>
                        <span class="tad-honor-block-title"><{$data.honor_title|escape}></span>
                    </span>
                </a>
            </li>
        <{/foreach}>
    </ul>
    <div class="text-right text-end">
        <a href="<{$xoops_url}>/modules/tad_honor/index.php" class="tad-honor-more"><span class="badge badge-info bg-info">more...</span></a>
    </div>
<{/if}>
