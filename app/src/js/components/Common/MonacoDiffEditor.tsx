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

import { DiffEditor, DiffEditorProps } from "@monaco-editor/react";
import { merge } from "lodash";
import { type editor } from "monaco-editor";
import * as _monaco from "~app/utilities/monaco";

type MonacoDiffEditorProps = DiffEditorProps;

const defaultOptions: MonacoDiffEditorProps["options"] = {
    wordWrap: "on",
    readOnly: false,
    automaticLayout: true,
    snippetSuggestions: "none",
    codeLens: false,
    contextmenu: false,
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
const MonacoDiffEditor = ({ theme = "light", options, ...props }: MonacoDiffEditorProps) => {
    return <DiffEditor theme={theme} options={merge(defaultOptions, options)} {...props} />;
};

export { MonacoDiffEditor, defaultOptions, type MonacoDiffEditorProps };
