<section class="tad-honor tad-honor-form">
    <form action="index.php" method="post" id="myForm" enctype="multipart/form-data" class="form-horizontal tad-honor-card" role="form">

      <!--標題-->
      <div class="form-group row mb-3">
        <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label" for="honor_title">
          <{$smarty.const._MD_TADHONOR_HONOR_TITLE}>
        </label>
        <div class="col-sm-10">
          <input type="text" name="honor_title" id="honor_title" class="form-control" value="<{$honor_title|default:''|escape}>" placeholder="<{$smarty.const._MD_TADHONOR_HONOR_TITLE}>" maxlength="255" required>
        </div>
      </div>

      <!--發佈日期-->
      <div class="form-group row mb-3">
        <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label" for="honor_date">
          <{$smarty.const._MD_TADHONOR_HONOR_DATE}>
        </label>
        <div class="col-sm-4">
          <input type="text" name="honor_date" id="honor_date" class="form-control" value="<{$honor_date|default:''|escape}>" onClick="WdatePicker({dateFmt:'yyyy-MM-dd' , startDate:'%y-%M-%d'})" placeholder="yyyy-MM-dd" pattern="\d{4}-\d{2}-\d{2}" autocomplete="off" required>
        </div>

        <!--發布單位-->
        <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label" for="honor_unit">
          <{$smarty.const._MD_TADHONOR_HONOR_UNIT}>
        </label>
        <div class="col-sm-4">
          <select name="honor_unit" id="honor_unit" class="form-control form-select">
            <{foreach from=$unit_array item=unit}>
              <option value="<{$unit.name|escape}>" <{if $honor_unit == $unit.name}>selected="selected"<{/if}>><{$unit.name|escape}></option>
            <{/foreach}>
          </select>
        </div>
      </div>

      <!--詳細內容-->
      <div class="form-group row mb-3">
        <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label">
          <{$smarty.const._MD_TADHONOR_HONOR_CONTENT}>
        </label>
        <div class="col-sm-10">
          <{$honor_content_editor|default:''}>
        </div>
      </div>

      <!--相關連結-->
      <div class="form-group row mb-3">
        <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label" for="honor_url">
          <{$smarty.const._MD_TADHONOR_HONOR_URL}>
        </label>
        <div class="col-sm-10">
          <input type="url" name="honor_url" id="honor_url" class="form-control" value="<{$honor_url|default:''|escape}>" placeholder="https://" maxlength="255" inputmode="url">
        </div>
      </div>

      <!--上傳-->
      <div class="form-group row mb-3">
        <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label">
          <{$smarty.const._MD_TADHONOR_UP_HONOR_SN}>
        </label>
        <div class="col-sm-10">
          <{$up_honor_sn_form|default:''}>
        </div>
      </div>

      <div class="text-center tad-honor-form-actions">
        <{$token_form|default:''}>
        <!--編號-->
        <input type="hidden" name="honor_sn" value="<{$honor_sn|default:''}>">
        <input type="hidden" name="op" value="<{$next_op|default:''}>">
        <button type="submit" class="btn btn-primary btn-lg"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}></button>
      </div>
    </form>
</section>
