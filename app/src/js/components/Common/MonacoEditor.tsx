// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

import Editor, { EditorProps } from "@monaco-editor/react";
import { merge } from "lodash";
import { type editor } from "monaco-editor";
import * as _monaco from "~app/utilities/monaco";

type MonacoEditorProps = EditorProps;

const defaultOptions: MonacoEditorProps["options"] = {
    wordWrap: "on",
    readOnly: false,
    automaticLayout: true,
    snippetSuggestions: "none",
    codeLens: false,
    contextmenu: false,
    // Config can be a mix of JSON and Twig syntax.
    // We are formatting as JSON and Twig syntax will be broken. Disable formatting on paste.
    // plain formatting is unaffected as it does not do anything.
    // User can still format manually using a button.
    formatOnPaste: false,
    inlayHints: {
        enabled: "off",
    },
    inlineSuggest: {
        enabled: false,
    },
    lightbulb: {
        enabled: "off" as editor.ShowLightbulbIconMode,
    },
    parameterHints: {
        enabled: false,
    },
    quickSuggestions: false,
    minimap: {
        enabled: false,
    },
};

/**
 * Component ensures that monaco web workers are loaded by importing app/utilities/monaco and configures default options
 */
const MonacoEditor = ({ theme = "light", options, ...props }: MonacoEditorProps) => {
    return <Editor theme={theme} options={merge(defaultOptions, options)} {...props} />;
};

export { MonacoEditor, defaultOptions, type MonacoEditorProps };
