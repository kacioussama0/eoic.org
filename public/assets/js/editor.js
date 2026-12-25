// Text editors of the admin forms, reachable as window.editors[field name].
window.editors = {};
(() => {
    const { fields, language, upload, texts } = document.currentScript.dataset;
    const words = JSON.parse(texts), C = window.CKEDITOR;
    const heading = (level, ...also) => ({ model: `heading${level}`, view: `h${level}`, title: `Heading ${level - 1}`, class: `ck-heading_heading${level}`, ...(also.length && { upcastAlso: also }) });

    for (const [name, content] of Object.entries(JSON.parse(fields))) {
        const area = document.querySelector(`textarea[name="${name}"]`);
        if (!area) continue;

        C.ClassicEditor.create(area, {
            licenseKey: 'GPL',
            language: { ui: language, content },
            plugins: [
                C.Essentials, C.Paragraph, C.Heading, C.Autoformat, C.TextTransformation, C.PasteFromOffice, C.RemoveFormat,
                C.Bold, C.Italic, C.Underline, C.Strikethrough, C.Subscript, C.Superscript, C.Highlight,
                C.Alignment, C.Indent, C.IndentBlock, C.List, C.ListProperties, C.TodoList, C.BlockQuote, C.HorizontalLine,
                C.Link, C.AutoLink, C.LinkImage, C.TextPartLanguage, C.SpecialCharacters, C.SpecialCharactersEssentials,
                C.Image, C.ImageUpload, C.ImageInsert, C.ImageCaption, C.ImageStyle, C.ImageToolbar, C.ImageResize, C.AutoImage, C.CKFinderUploadAdapter,
                C.Table, C.TableToolbar, C.TableProperties, C.TableCellProperties, C.TableColumnResize, C.TableCaption,
                C.MediaEmbed, C.FindAndReplace, C.SourceEditing, C.Fullscreen, C.WordCount, C.PendingActions,
            ],
            toolbar: {
                items: [
                    'undo', 'redo', '|', 'heading', '|', 'bold', 'italic', 'underline', 'highlight', 'link', '|',
                    'alignment', 'bulletedList', 'numberedList', 'blockQuote', '|', 'insertImage', 'mediaEmbed', 'insertTable', '|',
                    'findAndReplace', 'fullscreen',
                    'removeFormat', 'outdent', 'indent', 'strikethrough', 'subscript', 'superscript', 'horizontalLine', 'todoList', 'specialCharacters', 'textPartLanguage', 'sourceEditing',
                ],
                shouldNotGroupWhenFull: false,
            },
            // The page title is the only first-level heading of a page.
            heading: { options: [{ model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' }, heading(2, 'h1'), heading(3), heading(4)] },
            image: {
                insert: { type: 'auto', integrations: ['upload', 'url'] },
                resizeUnit: '%',
                toolbar: ['toggleImageCaption', 'imageTextAlternative', '|', 'imageStyle:block', 'imageStyle:alignLeft', 'imageStyle:alignRight', '|', 'resizeImage', 'linkImage'],
                resizeOptions: [['original', null], ['75', '75'], ['50', '50'], ['33', '33']].map(([key, value]) => ({ name: `resizeImage:${key}`, value, label: value ? `${value}%` : '100%' })),
            },
            table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', '|', 'tableCellProperties', 'tableProperties', 'toggleTableCaption'] },
            // Saves the player itself, which the public page needs to show a video.
            mediaEmbed: { previewsInData: true },
            link: {
                defaultProtocol: 'https://',
                decorators: { newTab: { mode: 'manual', label: words['new-tab'], attributes: { target: '_blank', rel: 'noopener' } } },
            },
            ckfinder: { uploadUrl: upload },
            ui: { viewportOffset: { top: document.querySelector('.admin-header')?.offsetHeight ?? 0 } },
        }).then(editor => {
            window.editors[name] = editor;
            // Saving during an upload would leave an empty frame in place of the photo.
            const pending = editor.plugins.get('PendingActions');
            area.form?.addEventListener('submit', event => {
                if (!pending.hasAny) return;
                event.preventDefault();
                event.stopImmediatePropagation();
                alert(words.uploading);
            }, true);
            const count = Object.assign(document.createElement('small'), { className: 'editor-count' });
            const show = () => count.textContent = words.words.replace(':count', editor.plugins.get('WordCount').words);
            editor.ui.view.element.after(count);
            editor.plugins.get('WordCount').on('update', show);
            show();
        }).catch(console.error);
    }
})();
