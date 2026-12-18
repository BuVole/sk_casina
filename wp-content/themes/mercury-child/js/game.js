(function($) {
    $(document).ready(function() {
        var $overlayContent = $(".game-overlay-content");
        
        $overlayContent.on("click", function() {
            $overlayContent.hide();
            $(".game-overlay img").hide();
            $(".game-game").show();
            
            var $code = $("#game-code");
            var $iframe = $("#game-iframe");
            
            if ($code.length) {
                var code = $code.data("code");
                $code.replaceWith(code);
            }
            
            if ($iframe.length) {
                var height = $iframe.data("height") && $iframe.data("height") != "0px" ? $iframe.data("height") : 'auto';
                
//                console.log('height', $iframe.data("height"), height);
                
                var iframe = '<iframe height="' + height + '" src="' + $iframe.data("src") + '" width="100%"></iframe>';
                $iframe.replaceWith(iframe);
                $(".game-game").height(height);
                
                window.chGameResizer.onResize(); // resize after overlay click to be sure
            }
            
            $(".game-overlay").height($(".game-game").children().height());
        });
        
        $overlayContent.click();
    });
    
    var Resizer = function(pattern) {
        this.pattern = pattern;
        
        var that = this;
        
        $(document).on("ready", function() {
            that.onReady(pattern);
        });
    };
    
    Resizer.prototype = {
        $e: null,
        pattern: null,
        
        onReady: function(pattern) {
            var that = this;

            $(window).on("resize", function() {
                that.onResize();
            });
            
            that.onResize(); // resize on load
        },
        
        onResize: function() {
            // LATER reinit until iframe is present too
            if (!this.$e || 3 != this.$e.length) {
//                console.log('init');
                this.$e = $(this.pattern);
            }
            
            var ratio = 1.77;
            var width = $(this.$e[0]).width();
            var height = width / ratio;
            
//            console.log('on resize', ratio, width, height, this.$e);
            
            this.$e.height(height);
        }
    };
    
    window.chGameResizer = new Resizer(".game-overlay, .game-game, .game-game iframe");
}(jQuery));
